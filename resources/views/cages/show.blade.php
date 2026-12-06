@extends('layouts.app', ['heading' => $cage->name])
@section('content')
    <div class="flex justify-between">
        <div>
            <p class="text-slate-500">{{ __($cage->type ?: 'General cage') }} · {{ $cage->location ?: __('Location not set') }}</p>
            <p class="mt-2 font-bold">{{ $cage->currentBirds->count() }}/{{ $cage->capacity }} {{ __('birds') }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('cages.edit', $cage) }}" class="rounded-xl border px-4 py-2 text-sm font-bold">{{ __('Edit') }}</a>
            <form method="POST" action="{{ route('cages.destroy', $cage) }}">
                @csrf
                @method('DELETE')
                <button class="rounded-xl bg-rose-50 px-4 py-2 text-sm font-bold text-rose-700">{{ __('Delete') }}</button>
            </form>
        </div>
    </div>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
            <h2 class="font-black">{{ __('Assigned birds') }}</h2>
            @forelse ($cage->currentBirds as $bird)
                <a href="{{ route('birds.show', $bird) }}" class="flex items-center gap-3 border-t py-4 dark:border-slate-800">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-100 text-emerald-700">✦</span>
                    <span><b>{{ $bird->name ?: __('Unnamed bird') }}</b><small class="block text-slate-400">{{ __($bird->species) }} · #{{ $bird->ring_number ?: __('No ring') }}</small></span>
                </a>
            @empty
                <p class="py-8 text-sm text-slate-500">{{ __('No birds assigned yet.') }}</p>
            @endforelse
        </section>
        <section class="rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
            <h2 class="font-black">{{ __('Cage activity history') }}</h2>
            @forelse ($cage->activities as $activity)
                <div class="border-t py-4 dark:border-slate-800">
                    <b>{{ $activity->title }}</b>
                    <p class="text-sm text-slate-500">{{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'j F Y g:i a' : 'M j, Y g:i A') }} · {{ __($activity->status) }}</p>
                    <p class="mt-1 text-xs text-emerald-600">{{ __('Birds:') }} {{ $activity->birds->pluck('name')->filter()->join(', ') ?: __('None') }}</p>
                </div>
            @empty
                <p class="py-8 text-sm text-slate-500">{{ __('No cage activities yet.') }}</p>
            @endforelse
        </section>
    </div>
@endsection
