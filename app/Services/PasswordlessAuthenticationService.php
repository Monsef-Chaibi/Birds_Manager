<?php

namespace App\Services;

use App\Mail\EmailVerificationCode;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PasswordlessAuthenticationService
{
    public function sendCode(string $email, Request $request): void
    {
        $email = self::normalizeEmail($email);
        $otp = EmailOtp::query()->where('email', $email)->first();

        if ($otp?->last_sent_at?->greaterThan(now()->subSeconds(60))) {
            throw ValidationException::withMessages([
                'email' => __('Please wait before requesting another verification code.'),
            ]);
        }

        $emailKey = 'otp:send:email:'.hash('sha256', $email);
        $ipKey = 'otp:send:ip:'.hash('sha256', (string) $request->ip());

        if (RateLimiter::tooManyAttempts($emailKey, 5) || RateLimiter::tooManyAttempts($ipKey, 10)) {
            throw ValidationException::withMessages([
                'email' => __('Too many code requests. Please try again later.'),
            ]);
        }

        RateLimiter::hit($emailKey, 3600);
        RateLimiter::hit($ipKey, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailOtp::query()->updateOrCreate(
            ['email' => $email],
            [
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(5),
                'attempts' => 0,
                'last_sent_at' => now(),
            ],
        );

        try {
            Mail::to($email)->send(new EmailVerificationCode($code));
        } catch (Throwable $exception) {
            Log::error('Passwordless verification email delivery failed.', [
                'exception_type' => $exception::class,
            ]);

            throw ValidationException::withMessages([
                'email' => __('We could not send the verification code. Please try again later.'),
            ]);
        }
    }

    public function verifyCode(string $email, string $code): User
    {
        $email = self::normalizeEmail($email);
        $failure = null;

        $user = DB::transaction(function () use ($email, $code, &$failure): ?User {
            $otp = EmailOtp::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($otp === null) {
                $failure = __('That code is no longer available. Request a new one.');

                return null;
            }

            if ($otp->expires_at->isPast()) {
                $otp->delete();
                $failure = __('That code has expired. Request a new one.');

                return null;
            }

            if ($otp->attempts >= 5) {
                $otp->delete();
                $failure = __('Too many incorrect attempts. Request a new code.');

                return null;
            }

            if (! Hash::check($code, $otp->code_hash)) {
                $otp->increment('attempts');

                if ($otp->attempts >= 5) {
                    $otp->delete();
                    $failure = __('Too many incorrect attempts. Request a new code.');
                } else {
                    $failure = __('The verification code is incorrect.');
                }

                return null;
            }

            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user !== null && ! $user->is_active) {
                $otp->delete();
                $failure = __('This account is currently disabled.');

                return null;
            }

            if ($user === null) {
                $user = new User;
                $user->forceFill([
                    'name' => null,
                    'email' => $email,
                    'email_verified_at' => now(),
                ]);
                $user->save();
            } else {
                $user->forceFill([
                    'email' => $email,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }

            $otp->delete();

            return $user;
        });

        if ($failure !== null) {
            throw ValidationException::withMessages(['code' => $failure]);
        }

        return $user ?? throw new \LogicException('The OTP verification did not return a user.');
    }

    public static function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }
}
