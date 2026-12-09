<?php

namespace App\Livewire\Auth;

use App\Models\EmailOtp;
use App\Services\BrowserTokenService;
use App\Services\PasswordlessAuthenticationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.auth')]
class Verify extends Component
{
    #[Locked]
    public string $email = '';

    public string $code = '';

    public int $resendAvailableAt = 0;

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute(Auth::user()->is_admin ? 'admin.dashboard' : 'dashboard');

            return;
        }

        $email = session('passwordless.email');

        if (! is_string($email) || $email === '') {
            $this->redirectRoute('access');

            return;
        }

        $this->email = $email;
        $this->refreshResendAvailability();
    }

    public function verifyCode(
        PasswordlessAuthenticationService $authentication,
        BrowserTokenService $tokens,
    ): void {
        $code = $this->code;
        $this->code = '';
        $this->resetErrorBag('code');

        if (preg_match('/\A\d{6}\z/', $code) !== 1) {
            $this->addError('code', __('Enter the six-digit code from your email.'));

            return;
        }

        $email = session('passwordless.email');

        if (! is_string($email) || $email === '') {
            $this->redirectRoute('access');

            return;
        }

        $user = $authentication->verifyCode($email, $code);
        $tokens->issue($user, request()->userAgent());

        Auth::login($user);
        session()->regenerate();
        session()->forget('passwordless.email');
        $tokens->allowRestoration();

        $this->redirectRoute($user->is_admin ? 'admin.dashboard' : 'dashboard');
    }

    public function resendCode(PasswordlessAuthenticationService $authentication): void
    {
        $email = session('passwordless.email');

        if (! is_string($email) || $email === '') {
            $this->redirectRoute('access');

            return;
        }

        try {
            $authentication->sendCode($email, request());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->code = '';
        $this->resendAvailableAt = now()->addSeconds(60)->timestamp;
        $this->resetErrorBag();
        session()->flash('status', __('A new verification code has been sent.'));
    }

    public function backToEmail(): void
    {
        session()->forget('passwordless.email');

        $this->redirectRoute('access');
    }

    private function refreshResendAvailability(): void
    {
        $otp = EmailOtp::query()->where('email', $this->email)->first();

        $this->resendAvailableAt = $otp?->last_sent_at
            ? $otp->last_sent_at->addSeconds(60)->timestamp
            : now()->timestamp;
    }
}
