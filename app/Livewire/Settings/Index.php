<?php

namespace App\Livewire\Settings;

use App\Models\BrowserToken;
use App\Services\BrowserTokenService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $notification = '';

    public function revokeDevice(int $tokenId, BrowserTokenService $tokens): void
    {
        $token = Auth::user()->browserTokens()->findOrFail($tokenId);
        $currentHash = $tokens->hash(request()->cookie($tokens->cookieName()));
        $isCurrentDevice = $currentHash !== null && hash_equals($token->token_hash, $currentHash);

        $token->delete();

        if ($isCurrentDevice) {
            $tokens->forgetCookie();
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();

            $this->redirectRoute('access');

            return;
        }

        $this->notification = __('Device access revoked.');
    }

    public function render()
    {
        $tokens = app(BrowserTokenService::class);
        $currentHash = $tokens->hash(request()->cookie($tokens->cookieName()));
        $devices = Auth::user()->browserTokens()
            ->where('expires_at', '>', now())
            ->orderByDesc('last_used_at')
            ->get()
            ->map(function (BrowserToken $token) use ($currentHash): BrowserToken {
                $token->setAttribute(
                    'is_current_device',
                    $currentHash !== null && hash_equals($token->token_hash, $currentHash),
                );

                return $token;
            });

        return view('livewire.settings.index', compact('devices'));
    }
}
