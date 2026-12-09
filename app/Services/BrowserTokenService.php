<?php

namespace App\Services;

use App\Models\BrowserToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class BrowserTokenService
{
    public function issue(User $user, ?string $userAgent): string
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addDays(365);

        $user->browserTokens()->create([
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
            'last_used_at' => now(),
            'user_agent' => $userAgent === null ? null : Str::limit($userAgent, 1000, ''),
        ]);

        session(['browser_auth_expires_at' => $expiresAt->timestamp]);

        Cookie::queue(cookie(
            $this->cookieName(),
            $token,
            now()->diffInMinutes($expiresAt),
            config('session.path', '/'),
            config('session.domain'),
            $this->secureCookie(),
            true,
            false,
            'lax',
        ));

        return $token;
    }

    public function findValid(?string $token): ?BrowserToken
    {
        $tokenHash = $this->hash($token);

        if ($tokenHash === null) {
            return null;
        }

        return BrowserToken::query()
            ->with('user')
            ->where('token_hash', $tokenHash)
            ->where('expires_at', '>', now())
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->first();
    }

    public function findValidForEmail(?string $token, string $email): ?BrowserToken
    {
        $browserToken = $this->findValid($token);

        if ($browserToken === null) {
            return null;
        }

        $user = $browserToken->user;

        if ($user === null || Str::lower(trim($user->email)) !== Str::lower(trim($email))) {
            return null;
        }

        return $browserToken;
    }

    public function revoke(?string $token): void
    {
        $tokenHash = $this->hash($token);

        if ($tokenHash !== null) {
            BrowserToken::query()->where('token_hash', $tokenHash)->delete();
        }
    }

    public function markUsed(BrowserToken $browserToken): void
    {
        if ($browserToken->last_used_at === null || $browserToken->last_used_at->lte(now()->subMinutes(5))) {
            $browserToken->forceFill(['last_used_at' => now()])->save();
        }
    }

    public function restorationIsSuppressed(Request $request): bool
    {
        return $request->cookie($this->logoutSuppressionCookieName()) === '1';
    }

    public function suppressRestoration(): void
    {
        Cookie::queue(cookie(
            $this->logoutSuppressionCookieName(),
            '1',
            60 * 24 * 365,
            config('session.path', '/'),
            config('session.domain'),
            $this->secureCookie(),
            true,
            false,
            'lax',
        ));
    }

    public function allowRestoration(): void
    {
        Cookie::queue(Cookie::forget(
            $this->logoutSuppressionCookieName(),
            config('session.path', '/'),
            config('session.domain'),
        ));
    }

    public function forgetCookie(): void
    {
        Cookie::queue(Cookie::forget(
            $this->cookieName(),
            config('session.path', '/'),
            config('session.domain'),
        ));
    }

    public function cookieName(): string
    {
        return (string) config('auth.browser_cookie_name', 'birds_manager_browser');
    }

    public function logoutSuppressionCookieName(): string
    {
        return $this->cookieName().'_logged_out';
    }

    public function secureCookie(): bool
    {
        return app()->isProduction() || (bool) config('session.secure', false);
    }

    public function hash(?string $token): ?string
    {
        if ($token === null || preg_match('/\A[a-f0-9]{64}\z/i', $token) !== 1) {
            return null;
        }

        return hash('sha256', $token);
    }
}
