<?php

namespace App\Livewire\Auth;

use App\Services\BrowserTokenService;
use App\Services\PasswordlessAuthenticationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.auth')]
class Access extends Component
{
    public string $email = '';

    public function mount(): void
    {
        if (Auth::check()) {
            $this->redirectRoute(Auth::user()->is_admin ? 'admin.dashboard' : 'dashboard');
        }
    }

    public function sendCode(
        PasswordlessAuthenticationService $authentication,
        BrowserTokenService $tokens,
    ): void {
        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $browserToken = $tokens->findValidForEmail(
            request()->cookie($tokens->cookieName()),
            $this->email,
        );

        if ($browserToken !== null) {
            Auth::login($browserToken->user);
            session()->regenerate();
            session()->put('browser_auth_expires_at', $browserToken->expires_at->timestamp);
            session()->forget('passwordless.email');
            $tokens->markUsed($browserToken);
            $tokens->allowRestoration();

            $this->redirectRoute($browserToken->user->is_admin ? 'admin.dashboard' : 'dashboard');

            return;
        }

        try {
            $authentication->sendCode($this->email, request());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        session(['passwordless.email' => $this->email]);
        session()->flash('status', __('If that email address can receive mail, a verification code is on its way.'));

        $this->redirectRoute('verify');
    }
}
