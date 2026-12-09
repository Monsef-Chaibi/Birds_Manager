<div class="space-y-7">
    <section><p class="text-xs font-black uppercase tracking-[.2em] text-emerald-700">{{ __('Global records') }}</p><h2 class="mt-1 text-3xl font-black tracking-tight">{{ __('Cage & breeding overview') }}</h2><p class="mt-2 text-sm text-slate-500">{{ __('Breeding activity and egg outcomes across all Toyori accounts.') }}</p></section>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['Total pairs', $pairCount, 'heart-pulse'], ['Active pairs', $activePairCount, 'activity'], ['Eggs recorded', $eggCount, 'egg'], ['Hatched eggs', $hatchedCount, 'sparkles']] as [$label, $value, $icon])
            <article wire:key="breeding-metric-{{ $loop->index }}" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800"><div class="flex justify-between"><p class="text-sm font-bold text-slate-500">{{ __($label) }}</p><i data-lucide="{{ $icon }}" class="h-5 w-5 text-emerald-700"></i></div><p class="mt-3 text-3xl font-black">{{ number_format($value) }}</p></article>
        @endforeach
    </section>
    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-lg font-black">{{ __('Breeding pairs') }}</h3><p class="text-xs text-slate-500">{{ __('Current and completed pairs from every owner.') }}</p></div><select wire:model.live="pairStatus" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="all">{{ __('All pairs') }}</option><option value="active">{{ __('Active') }}</option><option value="ended">{{ __('Ended') }}</option></select></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-start text-sm">
            <thead class="bg-slate-50 text-xs font-black uppercase text-slate-500 dark:bg-slate-800"><tr><th class="px-4 py-3">{{ __('Pair') }}</th><th class="px-4 py-3">{{ __('Cage') }}</th><th class="px-4 py-3">{{ __('Owner') }}</th><th class="px-4 py-3">{{ __('Started') }}</th><th class="px-4 py-3">{{ __('End date') }}</th><th class="px-4 py-3">{{ __('Eggs in cage') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($pairs as $pair)
                    <tr wire:key="breeding-pair-{{ $pair->id }}"><td class="px-4 py-3 font-bold">{{ $pair->maleBird?->name ?: __('Unnamed bird') }} + {{ $pair->femaleBird?->name ?: __('Unnamed bird') }}</td><td class="px-4 py-3">{{ $pair->cage?->name ?: '—' }}</td><td class="px-4 py-3">{{ $pair->cage?->user?->name ?: $pair->cage?->user?->email }}</td><td class="px-4 py-3">{{ $pair->started_at?->translatedFormat(app()->isLocale('ar') ? 'j M Y' : 'M j, Y') }}</td><td class="px-4 py-3">{{ $pair->ended_at?->translatedFormat(app()->isLocale('ar') ? 'j M Y' : 'M j, Y') ?? __('Active') }}</td><td class="px-4 py-3">{{ $pair->cage?->eggs_count ?? 0 }}</td></tr>
                @empty<tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ __('No breeding pairs have been recorded.') }}</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="pt-4">{{ $pairs->links(data: ['scrollTo' => false]) }}</div>
    </section>
    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-lg font-black">{{ __('Egg records') }}</h3><p class="text-xs text-slate-500">{{ __('Hatch status and parentage across all owners.') }}</p></div><select wire:model.live="eggStatus" class="rounded-xl border border-slate-200 bg-slate-50 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="all">{{ __('All egg statuses') }}</option>@foreach ($eggStatuses as $status)<option wire:key="egg-status-{{ $status }}" value="{{ $status }}">{{ __($status) }}</option>@endforeach</select></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[820px] text-start text-sm">
            <thead class="bg-slate-50 text-xs font-black uppercase text-slate-500 dark:bg-slate-800"><tr><th class="px-4 py-3">{{ __('Egg') }}</th><th class="px-4 py-3">{{ __('Species') }}</th><th class="px-4 py-3">{{ __('Parents') }}</th><th class="px-4 py-3">{{ __('Cage') }}</th><th class="px-4 py-3">{{ __('Owner') }}</th><th class="px-4 py-3">{{ __('Status') }}</th><th class="px-4 py-3">{{ __('Hatched on') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($eggs as $egg)
                    <tr wire:key="global-egg-{{ $egg->id }}"><td class="px-4 py-3 font-bold">{{ $egg->egg_number }}</td><td class="px-4 py-3">{{ __($egg->species) }}</td><td class="px-4 py-3">{{ $egg->fatherBird?->name ?: '—' }} + {{ $egg->motherBird?->name ?: '—' }}</td><td class="px-4 py-3">{{ $egg->cage?->name ?: '—' }}</td><td class="px-4 py-3">{{ $egg->cage?->user?->name ?: $egg->cage?->user?->email }}</td><td class="px-4 py-3"><span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">{{ __($egg->status) }}</span></td><td class="px-4 py-3">{{ $egg->hatched_at?->translatedFormat(app()->isLocale('ar') ? 'j M Y' : 'M j, Y') ?? '—' }}</td></tr>
                @empty<tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">{{ __('No egg records match this filter.') }}</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="pt-4">{{ $eggs->links(data: ['scrollTo' => false]) }}</div>
    </section>
</div>
