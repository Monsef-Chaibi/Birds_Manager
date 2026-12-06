@extends('layouts.app', ['heading' => $bird->name])
@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">{{ __($bird->species) }} · #{{ $bird->ring_number }}</p>
            <div class="mt-2 flex gap-2">
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">{{ __($bird->health_status) }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">{{ __($bird->gender ?: 'Gender unknown') }}</span>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('birds.edit', $bird) }}" data-modal-url="{{ route('birds.edit', [$bird, 'modal' => 1]) }}"
                data-modal-title="{{ __('Edit') }} {{ $bird->name }}"
                class="rounded-xl border px-4 py-2 text-sm font-bold">{{ __('Edit') }}</a>
            <form method="POST" action="{{ route('birds.destroy', $bird) }}">
                @csrf
                @method('DELETE')
                <button class="rounded-xl bg-rose-50 px-4 py-2 text-sm font-bold text-rose-700">{{ __('Delete') }}</button>
            </form>
        </div>
    </div>
    <section class="mt-6 rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
        <h2 class="font-black">{{ __('Family relationships') }}</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
                <p class="text-xs font-bold uppercase text-slate-400">{{ __('Father') }}</p>
                @if ($bird->fatherBird)
                    <a href="{{ route('birds.show', $bird->fatherBird) }}" class="mt-1 block font-bold text-emerald-700">
                        {{ $bird->fatherBird->name ?: __('Unnamed bird') }} · #{{ $bird->fatherBird->ring_number ?: __('No ring') }}
                    </a>
                @else
                    <p class="mt-1 text-sm text-slate-500">{{ __('Unknown') }}</p>
                @endif
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
                <p class="text-xs font-bold uppercase text-slate-400">{{ __('Mother') }}</p>
                @if ($bird->motherBird)
                    <a href="{{ route('birds.show', $bird->motherBird) }}" class="mt-1 block font-bold text-emerald-700">
                        {{ $bird->motherBird->name ?: __('Unnamed bird') }} · #{{ $bird->motherBird->ring_number ?: __('No ring') }}
                    </a>
                @else
                    <p class="mt-1 text-sm text-slate-500">{{ __('Unknown') }}</p>
                @endif
            </div>
        </div>
        <h3 class="mt-5 border-t pt-4 text-sm font-black dark:border-slate-800">{{ __('Offspring') }}</h3>
        <div class="mt-2 flex flex-wrap gap-2">
            @forelse ($children as $child)
                <a href="{{ route('birds.show', $child) }}"
                    class="rounded-xl bg-emerald-50 px-3 py-2 text-sm font-bold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
                    {{ $child->name ?: __('Unnamed bird') }} · #{{ $child->ring_number ?: __('No ring') }}
                </a>
            @empty
                <p class="text-sm text-slate-500">{{ __('No offspring recorded.') }}</p>
            @endforelse
        </div>
    </section>
    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_1.4fr]">
        <section class="rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
            <div class="flex items-center justify-between">
                <h2 class="font-black">{{ __('Current assignment') }}</h2>
                <a href="{{ route('birds.assignment', $bird) }}" data-modal-url="{{ route('birds.assignment', $bird) }}"
                    data-modal-title="{{ __('Assign') }} {{ $bird->name }}"
                    class="rounded-xl bg-emerald-500 px-3 py-2 text-xs font-bold text-white">{{ __('Assign / move') }}</a>
            </div>
            @if ($cage = $bird->currentCage->first())
                <div class="mt-4 rounded-2xl bg-emerald-50 p-4 dark:bg-emerald-500/10">
                    <p class="font-black">{{ $cage->name }}</p>
                    <p class="text-sm text-emerald-700">{{ $cage->location ?: __('Location not set') }}</p>
                </div>
                <form method="POST" action="{{ route('birds.unassign', $bird) }}" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm font-bold text-rose-600">{{ __('Remove assignment') }}</button>
                </form>
            @else
                <p class="mt-4 text-sm text-slate-500">{{ __('This bird is not assigned to a cage.') }}</p>
            @endif
            <dl class="mt-8 space-y-3 border-t pt-5 text-sm dark:border-slate-800">
                <div class="flex justify-between">
                    <dt class="text-slate-500">{{ __('Color') }}</dt>
                    <dd class="font-bold">{{ __($bird->color_mutations ?: '—') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">{{ __('Born') }}</dt>
                    <dd class="font-bold">{{ $bird->date_of_birth?->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') ?: '—' }}</dd>
                </div>
            </dl>
        </section>
        <section class="rounded-3xl bg-white p-6 shadow-sm dark:bg-[#1B5E20]">
            <div class="flex justify-between">
                <h2 class="font-black">{{ __('Activity history') }}</h2>
                <a href="{{ route('notes.create', ['bird_id' => $bird->id]) }}"
                    data-modal-url="{{ route('notes.create', ['modal' => 1, 'bird_id' => $bird->id]) }}"
                    data-modal-title="{{ __('Add note') }}"
                    class="text-sm font-bold text-emerald-600">+ {{ __('Note') }}</a>
            </div>
            @forelse ($bird->activities as $activity)
                <div class="border-t py-4 dark:border-slate-800">
                    <div class="flex justify-between">
                        <b>{{ $activity->title }}</b>
                        <small class="text-slate-400">{{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'j F Y g:i a' : 'M j, Y g:i A') }}</small>
                    </div>
                    <p class="text-sm text-slate-500">{{ $activity->description ?: __($activity->type) }}</p>
                </div>
            @empty
                <p class="py-8 text-sm text-slate-500">{{ __('No activities yet.') }}</p>
            @endforelse
            <h2 class="mt-6 border-t pt-5 font-black dark:border-slate-800">{{ __('Notes') }}</h2>
            @forelse ($bird->notes as $note)
                <div class="border-t py-3 dark:border-slate-800">
                    <b>{{ $note->title }}</b>
                    <p class="text-sm text-slate-500">{{ $note->description }}</p>
                </div>
            @empty
                <p class="py-4 text-sm text-slate-500">{{ __('No notes yet.') }}</p>
            @endforelse
        </section>
    </div>
@endsection
