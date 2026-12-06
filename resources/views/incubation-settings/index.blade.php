@extends('layouts.app', ['heading' => 'Incubation Settings'])
@section('content')
    <x-page-hero class="mb-6" eyebrow="Breeding settings" title="Set clear hatch windows for each species"
        description="Hatch dates are estimates, not guarantees. Updating a species recalculates its currently incubating eggs."
        icon="sliders-horizontal" />
    <div class="grid gap-5 xl:grid-cols-[1.5fr_1fr]">
        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
            <h2 class="mb-4 font-black">{{ __('Species settings') }}</h2>
            <div class="space-y-4">
                @forelse ($settings as $setting)
                    <form method="POST" action="{{ route('incubation-settings.update', $setting) }}" class="grid gap-3 rounded-2xl bg-slate-50 p-4 dark:bg-slate-800 sm:grid-cols-[1fr_130px_130px_auto] sm:items-end">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="text-xs font-bold uppercase text-slate-500">{{ __('Species') }}</label>
                            <p class="mt-2 font-bold">{{ __($setting->species) }}</p>
                        </div>
                        <label class="text-sm font-bold">{{ __('Minimum days') }}
                            <input required type="number" min="1" max="100" name="minimum_days" value="{{ $setting->minimum_days }}" class="mt-2 w-full rounded-xl border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                        </label>
                        <label class="text-sm font-bold">{{ __('Maximum days') }}
                            <input required type="number" min="1" max="100" name="maximum_days" value="{{ $setting->maximum_days }}" class="mt-2 w-full rounded-xl border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                        </label>
                        <button class="rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-bold text-white">{{ __('Save') }}</button>
                        @if ($errors->any())
                            <p class="text-xs text-rose-600 sm:col-span-4">{{ $errors->first('maximum_days') ?: $errors->first('minimum_days') }}</p>
                        @endif
                    </form>
                @empty
                    <p class="rounded-2xl bg-amber-50 p-4 text-sm text-amber-800">{{ __('No incubation settings yet. Add the values for your species before creating eggs.') }}</p>
                @endforelse
            </div>
        </section>
        <section class="h-fit rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
            <h2 class="font-black">{{ __('Add a species') }}</h2>
            <form method="POST" action="{{ route('incubation-settings.store') }}" class="mt-4 space-y-4">
                @csrf
                <label class="block text-sm font-bold">{{ __('Species name') }}
                    <input required name="species" value="{{ old('species') }}" maxlength="120" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="text-sm font-bold">{{ __('Minimum days') }}
                        <input required type="number" min="1" max="100" name="minimum_days" value="{{ old('minimum_days') }}" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    </label>
                    <label class="text-sm font-bold">{{ __('Maximum days') }}
                        <input required type="number" min="1" max="100" name="maximum_days" value="{{ old('maximum_days') }}" class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                    </label>
                </div>
                @if ($errors->any())
                    <ul class="list-inside list-disc text-xs text-rose-600">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                @endif
                <button class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-white">{{ __('Add settings') }}</button>
            </form>
        </section>
    </div>
@endsection
