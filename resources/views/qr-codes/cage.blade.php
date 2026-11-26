@extends('layouts.app', ['heading' => __('Cage profile')])

@section('content')
    @php
        $qrImage = app(\App\Services\QrCodeRenderer::class)->png($cage->qrUrl(), 500)->getDataUri();
        $currentBirds = $cage->currentBirds;
        $details = [
            ['Cage number', $cage->name],
            ['Type', $cage->type ?: '—'],
            ['Capacity', $cage->capacity],
            ['Location', $cage->location ?: '—'],
            ['Assigned birds', $currentBirds->count()],
            ['Created', $cage->created_at->translatedFormat('M j, Y')],
        ];
    @endphp

    <div class="mx-auto max-w-6xl space-y-6">
        <section class="relative isolate overflow-hidden rounded-[2rem] bg-gradient-to-br from-[#1B5E20] via-[#2E7D32] to-[#66BB6A] p-6 text-white shadow-xl shadow-green-950/10 sm:p-8">
            <div aria-hidden="true" class="pointer-events-none absolute -end-10 -top-20 h-64 w-64 rounded-full border border-white/10"></div>
            <div class="relative grid gap-8 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-black uppercase tracking-[.16em] text-green-50">
                        <i data-lucide="warehouse" class="h-4 w-4"></i>
                        {{ __('Scanned profile') }}
                    </span>
                    <h2 class="mt-4 text-3xl font-black tracking-tight sm:text-4xl">{{ $cage->name }}</h2>
                    <p class="mt-2 text-sm text-green-50/90 sm:text-base">
                        {{ $cage->type ?: __('Cage') }} · {{ __('Capacity') }}: {{ $cage->capacity }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold">{{ __('Assigned birds') }}: {{ $currentBirds->count() }}</span>
                        @if ($cage->location)
                            <span class="rounded-full bg-white/15 px-3 py-1 text-xs font-bold">{{ $cage->location }}</span>
                        @endif
                    </div>

                    <div class="mt-6 flex flex-wrap gap-2">
                        <a href="{{ route('cages.edit', $cage) }}"
                            data-modal-url="{{ route('cages.edit', [$cage, 'modal' => 1, 'lock_relationships' => 1]) }}"
                            data-modal-title="{{ __('Edit') }} {{ $cage->name }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9]">
                            <i data-lucide="pencil" class="h-4 w-4"></i>{{ __('Edit') }}
                        </a>
                        <a href="{{ route('notes.create', ['cage_id' => $cage->id]) }}"
                            data-modal-url="{{ route('notes.create', ['modal' => 1, 'lock_relationships' => 1, 'lock_bird' => 1, 'lock_cage' => 1, 'bird_id' => $currentBirds->count() === 1 ? $currentBirds->first()->id : null, 'cage_id' => $cage->id]) }}"
                            data-modal-title="{{ __('Add Note') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20">
                            <i data-lucide="notebook-pen" class="h-4 w-4"></i>{{ __('Add Note') }}
                        </a>
                        <a href="{{ route('activities.create', ['cage_id' => $cage->id]) }}"
                            data-modal-url="{{ route('activities.create', ['modal' => 1, 'lock_relationships' => 1, 'lock_bird' => 1, 'lock_cage' => 1, 'bird_ids' => $currentBirds->pluck('id')->all(), 'cage_ids' => [$cage->id]]) }}"
                            data-modal-title="{{ __('Add Activity') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20">
                            <i data-lucide="calendar-plus" class="h-4 w-4"></i>{{ __('Add Activity') }}
                        </a>
                        <button type="button" x-on:click="$dispatch('open-profile-feeding-program-modal')"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20">
                            <i data-lucide="utensils" class="h-4 w-4"></i>{{ __('Add Feeding Program') }}
                        </button>
                    </div>
                </div>

                <div class="mx-auto rounded-3xl bg-white p-3 shadow-xl md:mx-0">
                    <img src="{{ $qrImage }}" alt="{{ __('QR code for :name', ['name' => $cage->name]) }}"
                        class="h-40 w-40 rounded-2xl sm:h-48 sm:w-48">
                </div>
            </div>
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
            <div class="mb-4">
                <h3 class="text-xl font-black text-slate-900 dark:text-white">{{ __('Cage details') }}</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Profile information') }}</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @include('qr-codes._details', ['rows' => $details])
            </div>
            @if ($cage->description)
                <p class="mt-4 rounded-2xl bg-[#E8F5E9]/60 p-4 text-sm leading-6 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ $cage->description }}
                </p>
            @endif
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
            <div class="mb-4">
                <h3 class="text-xl font-black text-slate-900 dark:text-white">{{ __('Assigned birds') }}</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Birds currently assigned to this cage') }}</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($currentBirds as $bird)
                    <a href="{{ route('qr.bird.scan', $bird->qr_token) }}"
                        class="rounded-2xl bg-[#E8F5E9]/60 p-4 transition hover:bg-[#E8F5E9] dark:bg-slate-800 dark:hover:bg-slate-700">
                        <p class="font-bold text-slate-900 dark:text-white">{{ $bird->name ?: __('Unnamed bird') }}</p>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {{ $bird->species }}@if ($bird->ring_number) · {{ $bird->ring_number }}@endif
                        </p>
                    </a>
                @empty
                    <p class="rounded-2xl bg-[#E8F5E9]/60 p-4 text-sm text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                        {{ __('No birds assigned yet.') }}
                    </p>
                @endforelse
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
                <h3 class="mb-4 text-xl font-black text-slate-900 dark:text-white">{{ __('Activity and notes') }}</h3>
                <div class="space-y-3">
                    @forelse ($cage->activities as $activity)
                        <article class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h4 class="font-bold text-slate-900 dark:text-white">{{ $activity->title }}</h4>
                                <time class="text-xs text-slate-500 dark:text-slate-400">{{ $activity->starts_at?->translatedFormat('M j, Y') }}</time>
                            </div>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $activity->description ?: __($activity->type) }}</p>
                        </article>
                    @empty
                        <p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            {{ __('No activities yet.') }}
                        </p>
                    @endforelse
                </div>

                <h4 class="mb-3 mt-6 border-t border-slate-200 pt-5 text-lg font-black text-slate-900 dark:border-slate-700 dark:text-white">
                    {{ __('Notes') }}
                </h4>
                <div class="space-y-3">
                    @forelse ($cage->notes as $note)
                        <article class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h5 class="font-bold text-slate-900 dark:text-white">{{ $note->title }}</h5>
                                <time class="text-xs text-slate-500 dark:text-slate-400">{{ $note->recorded_at->translatedFormat('M j, Y') }}</time>
                            </div>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $note->description }}</p>
                        </article>
                    @empty
                        <p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            {{ __('No notes yet.') }}
                        </p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="text-xl font-black text-slate-900 dark:text-white">{{ __('Feeding programs') }}</h3>
                    <i data-lucide="utensils" class="h-5 w-5 text-[#1B5E20] dark:text-green-200"></i>
                </div>
                <div class="space-y-3">
                    @forelse ($cage->feedingPrograms as $program)
                        <article class="rounded-2xl bg-[#E8F5E9]/60 p-4 dark:bg-green-500/10">
                            <h4 class="font-bold text-[#1B5E20] dark:text-green-200">{{ $program->name }}</h4>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                {{ $program->items->map(fn ($item) => app()->isLocale('ar') && $item->food?->name_ar
                                    ? $item->food->name_ar
                                    : ($item->food?->name ?? $item->food_name))->join(', ') }}
                            </p>
                        </article>
                    @empty
                        <p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            {{ __('No feeding programs yet.') }}
                        </p>
                    @endforelse
                </div>
            </section>
        </div>

        @livewire('feeding-programs.index', [
            'contextBirdIds' => $currentBirds->pluck('id')->all(),
            'contextCageId' => $cage->id,
            'lockContextRelationships' => true,
            'modalOnly' => true,
        ], key('scanned-cage-feeding-program-'.$cage->id))
    </div>

    @push('scripts')
        <script>
            window.addEventListener('bird-manager:changed', () => window.location.reload());
        </script>
    @endpush
@endsection
