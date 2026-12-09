<div class="space-y-6">
    <section><p class="text-xs font-black uppercase tracking-[.2em] text-emerald-700">{{ __('Audit trail') }}</p><h2 class="mt-1 text-3xl font-black tracking-tight">{{ __('Activity logs') }}</h2><p class="mt-2 text-sm text-slate-500">{{ __('Events are recorded from the time this audit log is enabled. Earlier activity is not reconstructed.') }}</p></section>
    <section class="grid gap-3 rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 md:grid-cols-2">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Search subject, actor, or event…') }}" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800">
        <select wire:model.live="event" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="">{{ __('All activity types') }}</option>@foreach ($eventOptions as $key => $label)<option wire:key="log-filter-{{ $key }}" value="{{ $key }}">{{ $label }}</option>@endforeach</select>
    </section>
    <section class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800">
        <div class="overflow-x-auto"><table class="w-full min-w-[780px] text-start text-sm">
            <thead class="bg-slate-50 text-xs font-black uppercase tracking-wide text-slate-500 dark:bg-slate-800"><tr><th class="px-5 py-4">{{ __('Event') }}</th><th class="px-5 py-4">{{ __('Record') }}</th><th class="px-5 py-4">{{ __('Actor') }}</th><th class="px-5 py-4">{{ __('Time') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($logs as $log)
                    <tr wire:key="activity-log-{{ $log->id }}"><td class="px-5 py-4"><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-black text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">{{ $eventOptions[$log->event] ?? $log->event }}</span></td><td class="px-5 py-4 font-bold">{{ $log->subject_label ?: __('Record') }}</td><td class="px-5 py-4 text-slate-500">{{ $log->actor?->name ?: $log->actor?->email ?: __('System') }}</td><td class="px-5 py-4 text-slate-500" title="{{ $log->created_at->toDateTimeString() }}">{{ $log->created_at->diffForHumans() }}</td></tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-14 text-center"><i data-lucide="history" class="mx-auto h-8 w-8 text-slate-300"></i><p class="mt-3 font-bold">{{ __('No activity has been recorded yet.') }}</p><p class="mt-1 text-xs text-slate-500">{{ __('New registrations and bird, cage, breeding, egg, and account events will appear here.') }}</p></td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">{{ $logs->links() }}</div>
    </section>
</div>
