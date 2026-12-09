<div class="space-y-6">
    <section><p class="text-xs font-black uppercase tracking-[.2em] text-emerald-700">{{ __('Global records') }}</p><h2 class="mt-1 text-3xl font-black tracking-tight">{{ __('Cages') }}</h2><p class="mt-2 text-sm text-slate-500">{{ __('Platform-wide cage occupancy and owner overview.') }}</p></section>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['Total cages', $totalCages, 'warehouse'], ['Occupied cages', $occupiedCages, 'bird'], ['Empty cages', max(0, $totalCages - $occupiedCages), 'door-open'], ['Total capacity', $totalCapacity, 'scan-line']] as [$label, $value, $icon])
            <article wire:key="cage-metric-{{ $loop->index }}" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800"><div class="flex justify-between"><p class="text-sm font-bold text-slate-500">{{ __($label) }}</p><i data-lucide="{{ $icon }}" class="h-5 w-5 text-emerald-700"></i></div><p class="mt-3 text-3xl font-black">{{ number_format($value) }}</p></article>
        @endforeach
    </section>
    <section class="flex items-center gap-3 rounded-3xl bg-white p-4 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800"><i data-lucide="search" class="h-5 w-5 text-slate-400"></i><input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Search cage name or location…') }}" class="w-full border-0 bg-transparent text-sm outline-none ring-0 focus:ring-0"></section>
    <section class="grid gap-4 xl:grid-cols-2">
        @forelse ($cages as $cage)
            <article wire:key="global-cage-{{ $cage->id }}" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="text-lg font-black">{{ $cage->name }}</h3><p class="mt-1 text-sm text-slate-500">{{ $cage->type ? __($cage->type) : __('Unspecified') }} · {{ $cage->location ?: __('No location') }}</p></div><span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-black text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">{{ $cage->occupant_count }} / {{ $cage->capacity }} {{ __('birds') }}</span></div>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"><div class="h-full rounded-full bg-emerald-600" style="width: {{ $cage->capacity > 0 ? min(100, ($cage->occupant_count / $cage->capacity) * 100) : 0 }}%"></div></div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs"><span class="text-slate-500">{{ __('Owner') }}: <b class="text-slate-800 dark:text-slate-100">{{ $cage->user?->name ?: $cage->user?->email }}</b></span><span class="font-bold text-violet-700">{{ $cage->active_breeding_pairs_count }} {{ __('active pairs') }} · {{ $cage->breeding_pairs_count }} {{ __('total pairs') }}</span></div>
                <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    @forelse ($cage->currentBirds as $bird)<a wire:key="cage-bird-{{ $bird->id }}" href="{{ route('admin.birds.show', $bird) }}" class="rounded-full bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $bird->name ?: __('Unnamed bird') }}</a>
                    @empty<span class="text-xs text-slate-400">{{ __('No birds currently assigned.') }}</span>@endforelse
                </div>
            </article>
        @empty<p class="rounded-3xl bg-white p-10 text-center text-sm text-slate-500 dark:bg-slate-900 xl:col-span-2">{{ __('No cages match your search.') }}</p>@endforelse
    </section>
    <div>{{ $cages->links() }}</div>
</div>
