<div class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-bold text-emerald-700">{{ __($egg->species) }} · {{ $egg->cage->name }}</p>
            <h2 class="text-xl font-black">{{ $egg->egg_number }}</h2>
        </div>
        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-700">{{ __($egg->status) }}</span>
    </div>
    <div class="grid gap-3 rounded-2xl bg-slate-50 p-4 text-sm dark:bg-slate-800 sm:grid-cols-3">
        <p>{{ __('Earliest') }} <b class="block">{{ $egg->minimum_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</b></p>
        <p>{{ __('Estimated') }} <b class="block">{{ $egg->estimated_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</b></p>
        <p>{{ __('Latest') }} <b class="block">{{ $egg->maximum_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</b></p>
        @if ($egg->hatched_at)
            <p>{{ __('Actual hatch date') }} <b class="block">{{ $egg->hatched_at->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</b></p>
        @endif
    </div>
    <p class="text-sm"><span class="text-slate-500">{{ __('Father:') }}</span> {{ $egg->fatherBird->name ?: __('Unnamed bird') }} · #{{ $egg->fatherBird->ring_number ?: __('No ring') }}</p>
    <p class="text-sm"><span class="text-slate-500">{{ __('Mother:') }}</span> {{ $egg->motherBird->name ?: __('Unnamed bird') }} · #{{ $egg->motherBird->ring_number ?: __('No ring') }}</p>
    <p class="text-sm"><span class="text-slate-500">{{ __('Status:') }}</span> {{ __($egg->status) }}</p>
    <div class="flex flex-wrap justify-end gap-2">
        @if ($egg->hatched_bird_id)
            <a href="{{ route('birds.show', $egg->hatchedBird) }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Bird Created') }}</a>
        @elseif ($egg->status === 'Hatched')
            <a href="{{ route('birds.create', ['egg_id' => $egg->id]) }}" class="rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-white">{{ __('Create Bird') }}</a>
        @endif
        <a href="{{ route('eggs.show', $egg) }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Open egg details') }}</a>
    </div>
</div>
