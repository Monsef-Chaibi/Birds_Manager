<div id="egg-row-{{ $egg->id }}" class="grid gap-2 border-b border-slate-100 p-4 transition hover:bg-emerald-50/60 dark:border-slate-800 dark:hover:bg-slate-800 sm:grid-cols-[1.2fr_1fr_1fr_1.2fr_auto] sm:items-center">
    <a href="{{ route('eggs.show', $egg) }}"><b class="block">{{ $egg->egg_number }}</b><small class="text-slate-500">{{ $egg->species }}</small></a>
    <a href="{{ route('eggs.show', $egg) }}" class="text-sm">{{ $egg->cage->name }}</a>
    <a href="{{ route('eggs.show', $egg) }}" class="text-sm text-slate-500">{{ __('Father:') }} {{ $egg->fatherBird->name ?: __('Unnamed male') }}<small class="block">{{ __('Mother:') }} {{ $egg->motherBird->name ?: __('Unnamed female') }}</small></a>
    <a href="{{ route('eggs.show', $egg) }}" class="text-sm"><b>{{ $egg->estimated_hatch_date->translatedFormat('M j, Y') }}</b><small class="block text-slate-500">{{ $egg->minimum_hatch_date->translatedFormat('M j') }} – {{ $egg->maximum_hatch_date->translatedFormat('M j') }}</small></a>
    <div class="flex flex-col items-start gap-2">
        <a href="{{ route('eggs.show', $egg) }}" class="w-fit rounded-full px-3 py-1 text-xs font-bold {{ $egg->status === 'Incubating' ? 'bg-blue-100 text-blue-700' : ($egg->status === 'Hatched' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">{{ __($egg->status) }}</a>
        @if ($egg->hatched_bird_id)
            <a href="{{ route('birds.show', $egg->hatchedBird) }}" class="text-xs font-bold text-emerald-700">{{ __('Bird Created') }}</a>
        @elseif ($egg->status === 'Hatched')
            <a href="{{ route('birds.create', ['egg_id' => $egg->id]) }}" class="rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-white">{{ __('Create Bird') }}</a>
        @else
            <span class="text-xs text-slate-500">{{ __('Available when Hatched') }}</span>
        @endif
    </div>
</div>
