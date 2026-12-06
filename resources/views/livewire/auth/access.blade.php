<section class="rounded-[2rem] border border-white/80 bg-white/90 p-7 shadow-[0_24px_70px_rgba(27,94,32,.12)] backdrop-blur sm:p-9">
    <header class="mb-9 text-center">
        <div class="mx-auto mb-5 grid h-16 w-16 place-items-center rounded-[1.4rem] bg-[#1B5E20] text-2xl font-black text-white shadow-lg shadow-green-900/20">
            <span aria-hidden="true">BM</span>
        </div>
        <p class="text-sm font-extrabold tracking-wide text-[#388e3c]">{{ __('Birds Manager') }}</p>
        <h1 class="mt-3 text-3xl font-black tracking-tight text-slate-900">{{ __('Welcome back') }}</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">{{ __('Enter your email and we will send you a secure sign-in code.') }}</p>
    </header>

    @if (session('status'))
        <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="sendCode" class="space-y-5">
        <div>
            <label for="email" class="mb-2 block text-sm font-bold text-slate-700">{{ __('Email address') }}</label>
            <input id="email" type="email" wire:model="email" autocomplete="email" inputmode="email" required
                autofocus placeholder="you@example.com"
                class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#66BB6A] focus:bg-white focus:ring-4 focus:ring-green-100">
            @error('email')
                <p role="alert" class="mt-2 text-sm font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" wire:target="sendCode"
            class="flex w-full items-center justify-center gap-2 rounded-2xl bg-[#1B5E20] px-5 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-green-900/15 transition hover:bg-[#2e7d32] focus:outline-none focus:ring-4 focus:ring-green-200 disabled:cursor-wait disabled:opacity-70">
            <span wire:loading.remove wire:target="sendCode">{{ __('Send verification code') }}</span>
            <span wire:loading wire:target="sendCode">{{ __('Sending code…') }}</span>
        </button>
    </form>

    <div class="mt-7 flex items-center justify-center gap-2 text-xs text-slate-500">
        <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-[#388e3c]">
            <path fill-rule="evenodd" d="M10 1.75a.75.75 0 0 1 .31.067l6 2.667a.75.75 0 0 1 .444.685v4.22c0 3.89-2.44 7.353-6.104 8.67a.75.75 0 0 1-.508 0C6.48 16.742 4.04 13.28 4.04 9.39v-4.22a.75.75 0 0 1 .444-.685l6-2.667A.75.75 0 0 1 10 1.75Zm2.28 6.72a.75.75 0 1 0-1.06-1.06l-2.1 2.1-.84-.84a.75.75 0 0 0-1.06 1.06l1.37 1.37a.75.75 0 0 0 1.06 0l2.63-2.63Z" clip-rule="evenodd" />
        </svg>
        {{ __('No password needed. Codes expire after five minutes.') }}
    </div>
</section>
