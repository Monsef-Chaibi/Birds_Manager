<div class="space-y-7">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-black uppercase tracking-[.18em] text-[#388e3c]">{{ __('Account') }}</p>
            <h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900 dark:text-white">{{ __('Settings') }}</h2>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ __('Review and manage browsers with access to your aviary.') }}</p>
        </div>
    </header>

    @if (isset($notification) && $notification !== '')
        <p role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $notification }}</p>
    @endif

    <section class="rounded-3xl border border-[#dce9dc] bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-7">
        <div class="mb-6 flex items-start gap-4">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-[#E8F5E9] text-[#1B5E20] dark:bg-green-500/10 dark:text-green-300">
                <i data-lucide="monitor-smartphone" class="h-5 w-5"></i>
            </span>
            <div>
                <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ __('Active Devices') }}</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Each browser has its own persistent sign-in. Revoking a device will not affect your other browsers.') }}</p>
            </div>
        </div>

        @forelse ($devices as $device)
            <article wire:key="browser-token-{{ $device->id }}" class="flex flex-col gap-4 border-t border-slate-100 py-5 first:border-t-0 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="mt-1 text-[#388e3c]"><i data-lucide="laptop" class="h-5 w-5"></i></span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="font-bold text-slate-800 dark:text-slate-100">{{ $device->deviceDescription() }}</h4>
                            @if ($device->is_current_device)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-extrabold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">{{ __('This device') }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Last activity') }}:
                            {{ $device->last_used_at?->diffForHumans() ?? __('Not available') }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            {{ __('Expires') }}:
                            <time datetime="{{ $device->expires_at->toIso8601String() }}">{{ $device->expires_at->toDayDateTimeString() }}</time>
                        </p>
                    </div>
                </div>
                <button type="button" wire:click="revokeDevice({{ $device->id }})" wire:loading.attr="disabled"
                    wire:target="revokeDevice({{ $device->id }})"
                    class="shrink-0 rounded-xl border border-rose-200 px-4 py-2 text-sm font-bold text-rose-700 transition hover:bg-rose-50 disabled:opacity-60 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950">
                    {{ __('Revoke device') }}
                </button>
            </article>
        @empty
            <div class="rounded-2xl bg-slate-50 px-5 py-8 text-center text-sm text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                {{ __('No active browser sessions were found.') }}
            </div>
        @endforelse
    </section>
</div>
