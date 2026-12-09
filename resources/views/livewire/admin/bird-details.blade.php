<div class="space-y-6">
    <a href="{{ route('admin.birds.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-700"><i data-lucide="arrow-left" class="h-4 w-4 rtl:rotate-180"></i>{{ __('Back to birds') }}</a>
    <section class="rounded-3xl bg-[#173E2A] p-6 text-white shadow-xl shadow-emerald-950/10 sm:p-8">
        <p class="text-xs font-black uppercase tracking-[.2em] text-emerald-300">{{ __('Global bird record') }}</p>
        <div class="mt-3 flex flex-wrap items-end justify-between gap-4"><div><h2 class="text-3xl font-black">{{ $bird->name ?: __('Unnamed bird') }}</h2><p class="mt-1 text-sm text-emerald-50/70">{{ $bird->ring_number ?: __('No ring number') }} · {{ __($bird->species) }}</p></div><span class="rounded-full bg-white/10 px-3 py-1.5 text-sm font-bold">{{ __($bird->health_status) }}</span></div>
    </section>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['Owner', $bird->user?->name ?: $bird->user?->email ?: __('Unknown')], ['Sex', __($bird->gender ?: 'Unknown')], ['Mutation', $bird->color_mutations ?: '—'], ['Current cage', $bird->currentCage->pluck('name')->join(', ') ?: __('Unassigned')]] as [$label, $value])
            <article wire:key="bird-detail-{{ $loop->index }}" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800"><p class="text-xs font-bold text-slate-500">{{ __($label) }}</p><p class="mt-2 font-black">{{ $value }}</p></article>
        @endforeach
    </section>
    <section class="grid gap-5 lg:grid-cols-2">
        <article class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800"><h3 class="font-black">{{ __('Bird profile') }}</h3><dl class="mt-4 divide-y divide-slate-100 text-sm dark:divide-slate-800"><div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('Date of birth') }}</dt><dd class="font-bold">{{ $bird->date_of_birth?->translatedFormat(app()->isLocale('ar') ? 'j M Y' : 'M j, Y') ?? '—' }}</dd></div><div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('Added') }}</dt><dd class="font-bold">{{ $bird->created_at?->diffForHumans() }}</dd></div><div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">{{ __('Active breeding pairs') }}</dt><dd class="font-bold">{{ $bird->breedingPairsAsMale->count() + $bird->breedingPairsAsFemale->count() }}</dd></div></dl></article>
        <article class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800"><h3 class="font-black">{{ __('Pedigree') }}</h3><div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ([['Father', $bird->fatherBird], ['Mother', $bird->motherBird]] as [$label, $parent])
                <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800"><p class="text-xs font-bold text-slate-500">{{ __($label) }}</p>@if ($parent)<a href="{{ route('admin.birds.show', $parent) }}" class="mt-1 block font-black text-emerald-700">{{ $parent->name ?: __('Unnamed bird') }}</a><p class="text-xs text-slate-500">{{ $parent->ring_number }}</p>@else<p class="mt-1 font-semibold">{{ __('Not recorded') }}</p>@endif</div>
            @endforeach
        </div><p class="mt-4 text-xs font-bold text-slate-500">{{ __('Recorded offspring') }}</p><div class="mt-2 flex flex-wrap gap-2">
            @foreach ($bird->fatheredBirds->merge($bird->motheredBirds)->unique('id') as $child)<a wire:key="child-{{ $child->id }}" href="{{ route('admin.birds.show', $child) }}" class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">{{ $child->name ?: __('Unnamed bird') }}</a>@endforeach
            @if ($bird->fatheredBirds->isEmpty() && $bird->motheredBirds->isEmpty())<span class="text-sm text-slate-400">{{ __('No offspring recorded.') }}</span>@endif
        </div></article>
    </section>
    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100 dark:bg-slate-900 dark:ring-slate-800"><h3 class="font-black">{{ __('Eggs and breeding records') }}</h3><div class="mt-4 divide-y divide-slate-100 dark:divide-slate-800">
        @forelse ($eggs as $egg)<div wire:key="bird-egg-{{ $egg->id }}" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"><span class="font-bold">{{ $egg->egg_number }} · {{ __($egg->status) }}</span><span class="text-slate-500">{{ $egg->cage?->name ?: __('No cage') }} · {{ $egg->laying_date?->translatedFormat(app()->isLocale('ar') ? 'j M Y' : 'M j, Y') }}</span></div>
        @empty<p class="py-5 text-sm text-slate-500">{{ __('No eggs are linked to this bird.') }}</p>@endforelse
    </div></section>
</div>
