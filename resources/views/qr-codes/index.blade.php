@extends('layouts.app', ['heading' => __('QR Code Management')])

@push('head')
    <style>
        @font-face {
            font-family: "Playpen Sans";
            font-style: normal;
            font-weight: 100 900;
            src: url("{{ asset('fonts/PlaypenSans-VariableFont_wght.ttf') }}") format("truetype");
        }

        .qr-download-labels {
            font-family: "Playpen Sans", cursive;
        }
    </style>
@endpush

@section('content')
    <div class="space-y-6">
        <x-page-hero eyebrow="QR label studio" title="Print and share bird records"
            description="Choose birds or cages, then create printable labels that link directly to their records."
            icon="scan-line">
            <span
                class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-inset ring-white/15">
                <i data-lucide="bird" class="h-4 w-4"></i>
                {{ $birds->count() }} {{ __('birds listed') }}
            </span>
            <span
                class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-inset ring-white/15">
                <i data-lucide="warehouse" class="h-4 w-4"></i>
                {{ $cages->count() }} {{ __('cages listed') }}
            </span>
        </x-page-hero>

        <section
            class="rounded-3xl border border-[#A5D6A7]/70 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-black text-[#1B5E20] dark:text-green-200">{{ __('Find records') }}</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Filter the list by bird name, ring number, cage, or species.') }}
                    </p>
                </div>
                @if (request()->filled('search') || request()->filled('species'))
                    <a href="{{ route('qr.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-bold text-[#1B5E20] transition hover:bg-[#E8F5E9] dark:text-green-200 dark:hover:bg-green-500/10">
                        <i data-lucide="x" class="h-4 w-4"></i>
                        {{ __('Clear filters') }}
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('qr.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <label class="text-xs font-bold text-slate-600 dark:text-slate-300 sm:col-span-2">
                    {{ __('Search birds or cages') }}
                    <input name="search" value="{{ request('search') }}"
                        placeholder="{{ __('Search birds or cages...') }}"
                        class="bm-control mt-1.5 w-full rounded-xl text-sm">
                </label>
                <label class="text-xs font-bold text-slate-600 dark:text-slate-300">
                    {{ __('Species') }}
                    <select name="species" class="bm-control mt-1.5 w-full rounded-xl text-sm">
                        <option value="">{{ __('All species') }}</option>
                        @foreach ($species as $option)
                            <option value="{{ $option }}" @selected(request('species') === $option)>{{ __($option) }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit"
                    class="bm-button-primary inline-flex items-center justify-center gap-2 self-end rounded-xl text-sm font-bold shadow-sm shadow-green-900/10 transition">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    {{ __('Search') }}
                </button>
            </form>
        </section>

        <form method="GET" action="{{ route('qr.pdf') }}" x-data="{
            birdSearch: '',
            cageSearch: '',
            selectedBirds: [],
            selectedCages: [],
            visibleIds(type) {
                const search = (type === 'bird' ? this.birdSearch : this.cageSearch).trim().toLowerCase();

                return Array.from(this.$root.querySelectorAll('[data-qr-item]'))
                    .filter(card => card.dataset.qrItem === type && (!search || card.dataset.search.includes(search)))
                    .map(card => card.querySelector('input[type=checkbox]').value);
            },
            allSelected(type) {
                const key = type === 'bird' ? 'selectedBirds' : 'selectedCages';
                const ids = this.visibleIds(type);

                return ids.length > 0 && ids.every(id => this[key].includes(id));
            },
            toggleAll(type) {
                const key = type === 'bird' ? 'selectedBirds' : 'selectedCages';
                const ids = this.visibleIds(type);

                this[key] = this.allSelected(type) ?
                    this[key].filter(id => !ids.includes(id)) : [...new Set([...this[key], ...ids])];
            }
        }" class="space-y-5">
            <section
                class="flex flex-col gap-4 rounded-3xl border border-[#A5D6A7]/70 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div class="flex items-center gap-3">
                    <span
                        class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-[#E8F5E9] text-[#1B5E20] dark:bg-green-500/10 dark:text-green-200">
                        <i data-lucide="printer" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <p class="font-black text-slate-900 dark:text-white">{{ __('Prepare printable labels') }}</p>
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            <span x-text="selectedBirds.length + selectedCages.length">0</span>
                            {{ __('records selected') }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <label class="sr-only" for="qr-label-size">{{ __('Label size') }}</label>
                    <select id="qr-label-size" name="size" class="bm-control min-w-40 rounded-xl text-sm">
                        <option value="small">{{ __('Small') }} 4×4 cm</option>
                        <option value="medium" selected>{{ __('Medium') }} 5×5 cm</option>
                        <option value="large">{{ __('Large') }} 7×7 cm</option>
                    </select>
                    <button type="submit" :disabled="selectedBirds.length + selectedCages.length === 0"
                        class="qr-download-labels bm-button-primary inline-flex items-center justify-center gap-2 rounded-xl text-sm font-bold shadow-sm shadow-green-900/10 transition disabled:cursor-not-allowed disabled:opacity-50">
                        <i data-lucide="download" class="h-4 w-4"></i>
                        {{ __('Download PDF labels') }}
                    </button>
                </div>
            </section>

            <section
                class="rounded-3xl border border-[#A5D6A7]/70 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span
                            class="grid h-10 w-10 place-items-center rounded-2xl bg-[#E8F5E9] text-[#1B5E20] dark:bg-green-500/10 dark:text-green-200">
                            <i data-lucide="bird" class="h-5 w-5"></i>
                        </span>
                        <div>
                            <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ __('Bird QR codes') }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $birds->count() }}
                                {{ __('available') }}</p>
                        </div>
                    </div>
                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                        @if ($birds->isNotEmpty())
                            <button type="button" @click="toggleAll('bird')" :aria-pressed="allSelected('bird')"
                                aria-controls="bird-qr-items"
                                class="bm-button-outline inline-flex shrink-0 items-center justify-center rounded-xl px-3 py-2 text-sm font-bold transition">
                                <span
                                    x-text="allSelected('bird') ? '{{ __('Deselect all') }}' : '{{ __('Select all') }}'">{{ __('Select all') }}</span>
                            </button>
                        @endif
                        <label class="block w-full sm:max-w-xs">
                            <span class="sr-only">{{ __('Search birds...') }}</span>
                            <input type="search" x-model="birdSearch" placeholder="{{ __('Search birds...') }}"
                                class="bm-control w-full rounded-xl text-sm">
                        </label>
                    </div>
                </div>

                <div id="bird-qr-items" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @forelse ($birds as $bird)
                        <article data-qr-item="bird"
                            data-search="{{ strtolower(($bird->name ?? '') . ' ' . ($bird->ring_number ?? '') . ' ' . $bird->species) }}"
                            x-show="!birdSearch.trim() || $el.dataset.search.includes(birdSearch.trim().toLowerCase())"
                            class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 transition hover:-translate-y-0.5 hover:border-[#A5D6A7] hover:shadow-md has-[:checked]:border-[#66BB6A] has-[:checked]:bg-[#E8F5E9]/50 has-[:checked]:ring-2 has-[:checked]:ring-[#66BB6A]/20 dark:border-slate-700 dark:bg-slate-800/60 dark:has-[:checked]:bg-green-500/10">
                            <div class="flex items-start gap-3">
                                <input id="bird-{{ $bird->id }}" type="checkbox" name="birds[]"
                                    value="{{ $bird->id }}" x-model="selectedBirds"
                                    aria-label="{{ __('Select :name', ['name' => $bird->name ?: __('Unnamed bird')]) }}"
                                    class="mt-1 h-5 w-5 shrink-0 cursor-pointer accent-[#66BB6A]">
                                <label for="bird-{{ $bird->id }}"
                                    class="flex min-w-0 flex-1 cursor-pointer items-start gap-3">
                                    <span
                                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-[#1B5E20] shadow-sm dark:bg-slate-700 dark:text-green-200">
                                        <i data-lucide="bird" class="h-5 w-5"></i>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-black text-slate-900 dark:text-white">
                                            {{ $bird->name ?: __('Unnamed bird') }}
                                        </span>
                                        <span class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">
                                            {{ $bird->ring_number ?: '—' }} · {{ __($bird->species) }}
                                        </span>
                                    </span>
                                </label>
                            </div>
                            <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-200 pt-3 dark:border-slate-700">
                                <a href="{{ route('qr.bird.image', $bird->qr_token) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold text-[#1B5E20] transition hover:bg-[#E8F5E9] dark:text-green-200 dark:hover:bg-green-500/10">
                                    <i data-lucide="image" class="h-3.5 w-3.5"></i>{{ __('PNG') }}
                                </a>
                                <a href="{{ route('qr.bird.svg', $bird->qr_token) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold text-[#1B5E20] transition hover:bg-[#E8F5E9] dark:text-green-200 dark:hover:bg-green-500/10">
                                    <i data-lucide="code-2" class="h-3.5 w-3.5"></i>{{ __('SVG') }}
                                </a>
                                <a href="{{ route('qr.bird.scan', $bird->qr_token) }}"
                                    class="ms-auto inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-slate-700">
                                    <i data-lucide="external-link" class="h-3.5 w-3.5"></i>{{ __('View') }}
                                </a>
                            </div>
                        </article>
                    @empty
                        <div
                            class="rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700 sm:col-span-2 xl:col-span-3">
                            <i data-lucide="bird" class="mx-auto h-8 w-8 text-slate-400"></i>
                            <p class="mt-2 font-bold text-slate-700 dark:text-slate-200">{{ __('No birds found.') }}</p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                {{ __('Try changing your filters or add a bird first.') }}</p>
                        </div>
                    @endforelse
                    @if ($birds->isNotEmpty())
                        <p x-cloak
                            x-show="!Array.from($el.parentElement.querySelectorAll('[data-qr-item=bird]')).some(card => card.dataset.search.includes(birdSearch.trim().toLowerCase()))"
                            class="rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400 sm:col-span-2 xl:col-span-3">
                            {{ __('No birds match this search.') }}
                        </p>
                    @endif
                </div>
            </section>

            <section
                class="rounded-3xl border border-[#A5D6A7]/70 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <span
                            class="grid h-10 w-10 place-items-center rounded-2xl bg-[#E8F5E9] text-[#1B5E20] dark:bg-green-500/10 dark:text-green-200">
                            <i data-lucide="warehouse" class="h-5 w-5"></i>
                        </span>
                        <div>
                            <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ __('Cage QR codes') }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $cages->count() }}
                                {{ __('available') }}</p>
                        </div>
                    </div>
                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                        @if ($cages->isNotEmpty())
                            <button type="button" @click="toggleAll('cage')" :aria-pressed="allSelected('cage')"
                                aria-controls="cage-qr-items"
                                class="bm-button-outline inline-flex shrink-0 items-center justify-center rounded-xl px-3 py-2 text-sm font-bold transition">
                                <span
                                    x-text="allSelected('cage') ? '{{ __('Deselect all') }}' : '{{ __('Select all') }}'">{{ __('Select all') }}</span>
                            </button>
                        @endif
                        <label class="block w-full sm:max-w-xs">
                            <span class="sr-only">{{ __('Search cages or birds...') }}</span>
                            <input type="search" x-model="cageSearch"
                                placeholder="{{ __('Search cages or birds...') }}"
                                class="bm-control w-full rounded-xl text-sm">
                        </label>
                    </div>
                </div>

                <div id="cage-qr-items" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @forelse ($cages as $cage)
                        <article data-qr-item="cage"
                            data-search="{{ strtolower($cage->name . ' ' . $cage->currentBirds->map(fn($bird) => ($bird->name ?? '') . ' ' . ($bird->ring_number ?? ''))->join(' ')) }}"
                            x-show="!cageSearch.trim() || $el.dataset.search.includes(cageSearch.trim().toLowerCase())"
                            class="min-w-0 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 transition hover:-translate-y-0.5 hover:border-[#A5D6A7] hover:shadow-md has-[:checked]:border-[#66BB6A] has-[:checked]:bg-[#E8F5E9]/50 has-[:checked]:ring-2 has-[:checked]:ring-[#66BB6A]/20 dark:border-slate-700 dark:bg-slate-800/60 dark:has-[:checked]:bg-green-500/10">
                            <div class="flex items-start gap-3">
                                <input id="cage-{{ $cage->id }}" type="checkbox" name="cages[]"
                                    value="{{ $cage->id }}" x-model="selectedCages"
                                    aria-label="{{ __('Select :name', ['name' => $cage->name]) }}"
                                    class="mt-1 h-5 w-5 shrink-0 cursor-pointer accent-[#66BB6A]">
                                <label for="cage-{{ $cage->id }}"
                                    class="flex min-w-0 flex-1 cursor-pointer items-start gap-3">
                                    <span
                                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-[#1B5E20] shadow-sm dark:bg-slate-700 dark:text-green-200">
                                        <i data-lucide="warehouse" class="h-5 w-5"></i>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate font-black text-slate-900 dark:text-white">{{ $cage->name }}</span>
                                        <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">
                                            {{ $cage->currentBirds->count() }} {{ __('birds') }}
                                        </span>
                                    </span>
                                </label>
                            </div>
                            <p class="mt-3 truncate ps-8 text-xs text-slate-500 dark:text-slate-400">
                                @if ($cage->currentBirds->isNotEmpty())
                                    {{ $cage->currentBirds->pluck('name')->filter()->join(' · ') }}
                                @else
                                    {{ __('No birds assigned yet.') }}
                                @endif
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2 border-t border-slate-200 pt-3 dark:border-slate-700">
                                <a href="{{ route('qr.cage.image', $cage->qr_token) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold text-[#1B5E20] transition hover:bg-[#E8F5E9] dark:text-green-200 dark:hover:bg-green-500/10">
                                    <i data-lucide="image" class="h-3.5 w-3.5"></i>{{ __('PNG') }}
                                </a>
                                <a href="{{ route('qr.cage.svg', $cage->qr_token) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold text-[#1B5E20] transition hover:bg-[#E8F5E9] dark:text-green-200 dark:hover:bg-green-500/10">
                                    <i data-lucide="code-2" class="h-3.5 w-3.5"></i>{{ __('SVG') }}
                                </a>
                                <a href="{{ route('qr.cage.scan', $cage->qr_token) }}"
                                    class="ms-auto inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-slate-700">
                                    <i data-lucide="external-link" class="h-3.5 w-3.5"></i>{{ __('View') }}
                                </a>
                            </div>
                        </article>
                    @empty
                        <div
                            class="rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700 sm:col-span-2 xl:col-span-3">
                            <i data-lucide="warehouse" class="mx-auto h-8 w-8 text-slate-400"></i>
                            <p class="mt-2 font-bold text-slate-700 dark:text-slate-200">{{ __('No cages found.') }}</p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                {{ __('Try changing your filters or add a cage first.') }}</p>
                        </div>
                    @endforelse
                    @if ($cages->isNotEmpty())
                        <p x-cloak
                            x-show="!Array.from($el.parentElement.querySelectorAll('[data-qr-item=cage]')).some(card => card.dataset.search.includes(cageSearch.trim().toLowerCase()))"
                            class="rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400 sm:col-span-2 xl:col-span-3">
                            {{ __('No cages match this search.') }}
                        </p>
                    @endif
                </div>
            </section>
        </form>
    </div>
@endsection
