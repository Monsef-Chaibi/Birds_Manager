@extends('layouts.app', ['heading' => __('Bird profile')])

@section('content')
    @php
        $qrImage = app(\App\Services\QrCodeRenderer::class)->png($bird->qrUrl(), 500)->getDataUri();
        $currentCage = $bird->currentCage->first();
        $details = [
            ['Species', __($bird->species)],
            ['Ring number', $bird->ring_number ?: '—'],
            ['Color & mutation', __($bird->color_mutations ?: '—')],
            ['Gender', __($bird->gender ?: '—')],
            ['Current cage', $currentCage?->name ?: __('Unassigned')],
            ['Created', $bird->created_at->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y')],
        ];
    @endphp

    <div class="mx-auto max-w-6xl space-y-6">
        <section class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#1B5E20] via-[#2E7D32] to-[#66BB6A] p-4 text-white shadow-xl shadow-green-950/10 sm:rounded-[2rem] sm:p-8">
            <div aria-hidden="true" class="pointer-events-none absolute -end-10 -top-20 h-64 w-64 rounded-full border border-white/10"></div>
            <div class="relative grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-5 md:grid-cols-[minmax(0,1fr)_auto] md:gap-x-8">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[10px] font-black uppercase tracking-[.16em] text-green-50 sm:px-3 sm:py-1.5 sm:text-xs">
                        <i data-lucide="bird" class="h-4 w-4"></i>
                        {{ __('Scanned profile') }}
                    </span>
                    <h2 class="mt-3 break-words text-2xl font-black tracking-tight sm:mt-4 sm:text-4xl">
                        {{ $bird->name ?: $bird->ring_number ?: __('Unnamed bird') }}
                    </h2>
                    <p class="mt-2 text-xs leading-relaxed text-green-50/90 sm:text-base">
                        {{ __($bird->species) }} · {{ __('Ring number') }}: {{ $bird->ring_number ?: '—' }}
                    </p>
                    <div class="mt-3 flex flex-wrap gap-1.5 sm:mt-4 sm:gap-2">
                        <span class="rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold sm:px-3 sm:text-xs">{{ __($bird->health_status ?: 'Healthy') }}</span>
                        <span class="rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold sm:px-3 sm:text-xs">{{ __($bird->gender ?: 'Unknown') }}</span>
                        @if ($currentCage)
                            <span class="rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold sm:px-3 sm:text-xs">{{ $currentCage->name }}</span>
                        @endif
                    </div>
                </div>

                <div class="justify-self-end rounded-2xl bg-white p-1.5 shadow-xl sm:rounded-3xl sm:p-2 md:col-start-2 md:row-span-2 md:row-start-1 md:p-3">
                    <img src="{{ $qrImage }}" alt="{{ __('QR code for :name', ['name' => $bird->name ?: $bird->ring_number]) }}"
                        class="h-24 w-24 rounded-xl sm:h-32 sm:w-32 sm:rounded-2xl md:h-48 md:w-48">
                </div>

                <div class="col-span-2 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap md:col-span-1 md:col-start-1 md:row-start-2">
                    <a href="{{ route('birds.edit', $bird) }}"
                        data-modal-url="{{ route('birds.edit', [$bird, 'modal' => 1, 'lock_relationships' => 1]) }}"
                        data-modal-title="{{ __('Edit') }} {{ $bird->name ?: $bird->ring_number }}"
                        class="inline-flex min-w-0 items-center justify-center gap-1.5 rounded-xl bg-white px-2.5 py-3 text-center text-xs font-bold leading-tight text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9] sm:gap-2 sm:px-4 sm:py-2.5 sm:text-sm">
                        <i data-lucide="pencil" class="h-4 w-4 shrink-0"></i>{{ __('Edit') }}
                    </a>
                    <a href="{{ route('notes.create', ['bird_id' => $bird->id]) }}"
                        data-modal-url="{{ route('notes.create', ['modal' => 1, 'lock_relationships' => 1, 'lock_bird' => 1, 'lock_cage' => 1, 'bird_id' => $bird->id, 'cage_id' => $currentCage?->id]) }}"
                        data-modal-title="{{ __('Add Note') }}"
                        class="inline-flex min-w-0 items-center justify-center gap-1.5 rounded-xl border border-white/25 bg-white/10 px-2.5 py-3 text-center text-xs font-bold leading-tight text-white transition hover:bg-white/20 sm:gap-2 sm:px-4 sm:py-2.5 sm:text-sm">
                        <i data-lucide="notebook-pen" class="h-4 w-4 shrink-0"></i>{{ __('Add Note') }}
                    </a>
                    <a href="{{ route('activities.create', ['bird_id' => $bird->id]) }}"
                        data-modal-url="{{ route('activities.create', ['modal' => 1, 'lock_relationships' => 1, 'lock_bird' => 1, 'lock_cage' => 1, 'bird_ids' => [$bird->id], 'cage_ids' => $currentCage ? [$currentCage->id] : []]) }}"
                        data-modal-title="{{ __('Add Activity') }}"
                        class="inline-flex min-w-0 items-center justify-center gap-1.5 rounded-xl border border-white/25 bg-white/10 px-2.5 py-3 text-center text-xs font-bold leading-tight text-white transition hover:bg-white/20 sm:gap-2 sm:px-4 sm:py-2.5 sm:text-sm">
                        <i data-lucide="calendar-plus" class="h-4 w-4 shrink-0"></i>{{ __('Add Activity') }}
                    </a>
                    <button type="button" x-on:click="$dispatch('open-profile-feeding-program-modal')"
                        class="inline-flex min-w-0 items-center justify-center gap-1.5 rounded-xl border border-white/25 bg-white/10 px-2.5 py-3 text-center text-xs font-bold leading-tight text-white transition hover:bg-white/20 sm:gap-2 sm:px-4 sm:py-2.5 sm:text-sm">
                        <i data-lucide="utensils" class="h-4 w-4 shrink-0"></i>{{ __('Add Feeding Program') }}
                    </button>
                </div>
            </div>
        </section>

        <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
            <div class="mb-4">
                <h3 class="text-xl font-black text-slate-900 dark:text-white">{{ __('Bird details') }}</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Profile information') }}</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @include('qr-codes._details', ['rows' => $details])
                <div class="rounded-2xl bg-[#E8F5E9]/60 p-4 dark:bg-slate-800">
                    <p class="text-xs font-bold text-slate-500">{{ __('Father') }}</p>
                    @if ($bird->fatherBird)
                        <p class="mt-1 break-words font-black text-slate-900 dark:text-white">
                            {{ $bird->fatherBird->name ?: __('Unnamed bird') }}
                        </p>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {{ __($bird->fatherBird->species) }} · #{{ $bird->fatherBird->ring_number ?: __('No ring') }}
                        </p>
                    @else
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Unknown') }}</p>
                    @endif
                </div>
                <div class="rounded-2xl bg-[#E8F5E9]/60 p-4 dark:bg-slate-800">
                    <p class="text-xs font-bold text-slate-500">{{ __('Mother') }}</p>
                    @if ($bird->motherBird)
                        <p class="mt-1 break-words font-black text-slate-900 dark:text-white">
                            {{ $bird->motherBird->name ?: __('Unnamed bird') }}
                        </p>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {{ __($bird->motherBird->species) }} · #{{ $bird->motherBird->ring_number ?: __('No ring') }}
                        </p>
                    @else
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('Unknown') }}</p>
                    @endif
                </div>
            </div>
            @if ($bird->description)
                <p class="mt-4 rounded-2xl bg-[#E8F5E9]/60 p-4 text-sm leading-6 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ $bird->description }}
                </p>
            @endif
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70 dark:bg-slate-900 dark:ring-slate-800 sm:p-6">
                <h3 class="mb-4 text-xl font-black text-slate-900 dark:text-white">{{ __('Activity and notes') }}</h3>
                <div class="space-y-3">
                    @forelse ($activities as $activity)
                        <article class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h4 class="font-bold text-slate-900 dark:text-white">{{ $activity->title }}</h4>
                                <time class="text-xs text-slate-500 dark:text-slate-400">{{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</time>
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
                    @forelse ($bird->notes as $note)
                        <article class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h5 class="font-bold text-slate-900 dark:text-white">{{ $note->title }}</h5>
                                <time class="text-xs text-slate-500 dark:text-slate-400">{{ $note->recorded_at->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</time>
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
                    @forelse ($feedingPrograms as $program)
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
            'contextBirdId' => $bird->id,
            'contextCageId' => $currentCage?->id,
            'lockContextRelationships' => true,
            'modalOnly' => true,
        ], key('scanned-bird-feeding-program-'.$bird->id))
    </div>

    @push('scripts')
        <script>
            window.addEventListener('bird-manager:changed', () => window.location.reload());
        </script>
    @endpush
@endsection
