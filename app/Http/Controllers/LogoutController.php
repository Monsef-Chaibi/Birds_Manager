<?php

namespace App\Http\Controllers;

use App\Services\BrowserTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function __invoke(Request $request, BrowserTokenService $tokens): RedirectResponse
    {
        $tokens->revoke($request->cookie($tokens->cookieName()));
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $tokens->forgetCookie();
        $tokens->suppressRestoration();

        return redirect()->route('access');
    }
}
