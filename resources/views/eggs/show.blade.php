@extends('layouts.app', ['heading' => __('Egg Details')])
@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm font-bold text-emerald-700">{{ __($egg->species) }} · {{ $egg->cage->name }}</p>
                <h2 class="mt-1 text-3xl font-black">{{ $egg->egg_number }}</h2>
                <p class="mt-2 text-sm text-slate-500">{{ __('Laid') }} {{ $egg->laying_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }} · {{ __('Incubation started') }} {{ $egg->incubation_start_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="rounded-full bg-blue-100 px-3 py-1.5 text-sm font-bold text-blue-700">{{ __($egg->status) }}</span>
                @if ($egg->hatched_bird_id)
                    <a href="{{ route('birds.show', $egg->hatchedBird) }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Bird Created') }}</a>
                @elseif ($egg->status === 'Hatched')
                    <a href="{{ route('birds.create', ['egg_id' => $egg->id]) }}" class="rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-white">{{ __('Create Bird') }}</a>
                @endif
                <a href="{{ route('eggs.edit', $egg) }}" class="rounded-xl border px-4 py-3 text-sm font-bold">{{ __('Edit egg') }}</a>
            </div>
        </div>

        @if (! $egg->hatched_bird_id && $egg->status !== 'Hatched')
            <p class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
                {{ __('Create Bird becomes available after this egg is marked Hatched.') }}
                <a href="{{ route('eggs.edit', $egg) }}" class="font-bold underline">{{ __('Edit egg status') }}</a>
            </p>
        @endif

        <div class="mt-6 grid gap-5 md:grid-cols-2">
            <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
                <h3 class="font-black">{{ __('Expected hatch dates') }} <span class="text-xs font-normal text-slate-500">· {{ __('estimates') }}</span></h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('Earliest') }}</dt><dd class="font-bold">{{ $egg->minimum_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('Estimated') }}</dt><dd class="font-bold text-emerald-700">{{ $egg->estimated_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('Latest') }}</dt><dd class="font-bold">{{ $egg->maximum_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</dd></div>
                    @if ($egg->hatched_at)
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ __('Actual hatch date') }}</dt><dd class="font-bold">{{ $egg->hatched_at->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</dd></div>
                    @endif
                </dl>
            </section>
            <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
                <h3 class="font-black">{{ __('Parents') }}</h3>
                <div class="mt-4 space-y-3 text-sm">
                    <p><span class="text-slate-500">{{ __('Father') }}</span><a href="{{ route('birds.show', $egg->fatherBird) }}" class="mt-1 block font-bold">{{ $egg->fatherBird->name ?: __('Unnamed bird') }} · #{{ $egg->fatherBird->ring_number ?: __('No ring') }}</a></p>
                    <p><span class="text-slate-500">{{ __('Mother') }}</span><a href="{{ route('birds.show', $egg->motherBird) }}" class="mt-1 block font-bold">{{ $egg->motherBird->name ?: __('Unnamed bird') }} · #{{ $egg->motherBird->ring_number ?: __('No ring') }}</a></p>
                </div>
            </section>
        </div>

        <section class="mt-5 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
            <h3 class="font-black">{{ __('Notes') }}</h3>
            <p class="mt-3 whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ $egg->notes ?: __('No notes recorded.') }}</p>
        </section>
    </div>
@endsection
