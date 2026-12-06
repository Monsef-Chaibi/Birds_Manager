<section class="rounded-[2rem] border border-white/80 bg-white/90 p-7 shadow-[0_24px_70px_rgba(27,94,32,.12)] backdrop-blur sm:p-9">
    <header class="mb-8 text-center">
        <a href="{{ route('access') }}" class="mx-auto mb-5 grid h-14 w-14 place-items-center rounded-2xl bg-[#1B5E20] text-xl font-black text-white shadow-lg shadow-green-900/20" aria-label="{{ __('Birds Manager') }}">BM</a>
        <p class="text-sm font-extrabold tracking-wide text-[#388e3c]">{{ __('Birds Manager') }}</p>
        <h1 class="mt-3 text-3xl font-black tracking-tight text-slate-900">{{ __('Check your email') }}</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">
            {{ __('We sent a six-digit verification code to') }}
            <span class="font-bold text-slate-700">{{ $email }}</span>
        </p>
    </header>

    @if (session('status'))
        <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form wire:submit="verifyCode" class="space-y-5">
        <div>
            <label for="verification-code" class="mb-2 block text-center text-sm font-bold text-slate-700">{{ __('Verification code') }}</label>
            <input id="verification-code" type="text" wire:model="code" inputmode="numeric" autocomplete="one-time-code"
                pattern="[0-9]*" maxlength="6" autofocus required
                x-on:input="$event.target.value = $event.target.value.replace(/\D/g, '').slice(0, 6); if ($event.target.value.length === 6) $event.target.form.requestSubmit()"
                class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-center font-mono text-3xl font-black tracking-[.45em] text-slate-900 outline-none transition focus:border-[#66BB6A] focus:bg-white focus:ring-4 focus:ring-green-100">
            @error('code')
                <p role="alert" class="mt-2 text-center text-sm font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="verifyCode"
            class="flex w-full items-center justify-center gap-2 rounded-2xl bg-[#1B5E20] px-5 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-green-900/15 transition hover:bg-[#2e7d32] focus:outline-none focus:ring-4 focus:ring-green-200 disabled:cursor-wait disabled:opacity-70">
            <span wire:loading.remove wire:target="verifyCode">{{ __('Verify and continue') }}</span>
            <span wire:loading wire:target="verifyCode">{{ __('Checking code…') }}</span>
        </button>
    </form>

    <div class="mt-6 text-center text-sm">
        <div wire:key="resend-countdown-{{ $resendAvailableAt }}"
            x-data="{ remaining: Math.max(0, {{ $resendAvailableAt }} - Math.floor(Date.now() / 1000)) }"
            x-init="window.setInterval(() => remaining = Math.max(0, remaining - 1), 1000)">
            <button type="button" wire:click="resendCode" wire:loading.attr="disabled" wire:target="resendCode"
                x-bind:disabled="remaining > 0"
                class="font-bold text-[#2e7d32] transition hover:text-[#1B5E20] disabled:cursor-not-allowed disabled:text-slate-400">
                <span x-show="remaining > 0">{{ __('Resend code in') }} <span x-text="remaining"></span>s</span>
                <span x-show="remaining === 0" x-cloak>{{ __('Resend code') }}</span>
            </button>
        </div>
        <p class="mt-3 text-xs leading-5 text-slate-500">{{ __('The code expires in five minutes. Never share it with anyone.') }}</p>
        @error('email')
            <p role="alert" class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <button type="button" wire:click="backToEmail"
        class="mt-7 w-full rounded-2xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">
        {{ __('Back to email') }}
    </button>
</section>
