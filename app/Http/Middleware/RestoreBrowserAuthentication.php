<?php

namespace App\Http\Middleware;

use App\Services\BrowserTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RestoreBrowserAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $tokens = app(BrowserTokenService::class);
        if ($tokens->restorationIsSuppressed($request)) {
            return $next($request);
        }

        $rawToken = $request->cookie($tokens->cookieName());
        $browserToken = $tokens->findValid($rawToken);

        if ($browserToken === null) {
            if ($rawToken !== null) {
                $tokens->forgetCookie();
            }

            if (Auth::check() && $request->session()->has('browser_auth_expires_at')) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return $next($request);
        }

        if (! Auth::check() || Auth::id() !== $browserToken->user_id) {
            Auth::login($browserToken->user);
            $request->session()->regenerate();
        }

        $request->session()->put('browser_auth_expires_at', $browserToken->expires_at->timestamp);

        $tokens->markUsed($browserToken);

        return $next($request);
    }
}
