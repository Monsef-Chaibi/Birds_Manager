<div>
    <x-page-hero class="mb-6" eyebrow="Aviary spaces" title="Every cage, clearly accounted for"
        description="Review capacity, assigned birds, and recent activity across your aviary." icon="warehouse">
        <button type="button" wire:click="openCreateModal"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9] focus:outline-none focus:ring-4 focus:ring-white/30">
            <i data-lucide="plus" class="h-4 w-4"></i>
            {{ __('Add cage') }}
        </button>
    </x-page-hero>

    <div x-data="{ open: false }" class="relative mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @if ($search)
                    <span class="bm-chip rounded-full px-3 py-1.5 text-xs font-bold">{{ $search }} <button
                            type="button" class="bm-compact-control" wire:click="$set('search', '')">×</button></span>
                @endif
                @if ($maxBirdCount !== '')
                    <span class="bm-chip rounded-full px-3 py-1.5 text-xs font-bold">0–{{ $maxBirdCount }}
                        {{ __('birds') }} <button type="button" class="bm-compact-control"
                            wire:click="$set('maxBirdCount', '')">×</button></span>
                @endif
                @if ($birdType)
                    <span class="bm-chip rounded-full px-3 py-1.5 text-xs font-bold">{{ $birdType }} <button
                            type="button" class="bm-compact-control"
                            wire:click="$set('birdType', '')">×</button></span>
                @endif
            </div>
            <button type="button" @click="open = !open"
                class="bm-button-outline inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold">
                <i data-lucide="filter" class="h-4 w-4"></i>
                {{ __('Filters') }}
                @if ($search || $maxBirdCount !== '' || $birdType)
                    <span
                        class="grid h-5 min-w-5 place-items-center rounded-full bg-[#66BB6A] px-1 text-[10px] text-white">!</span>
                @endif
            </button>
        </div>
        <div x-cloak x-show="open" x-transition @click.outside="open = false"
            class="bm-filter-panel absolute end-0 top-12 z-30 w-full max-w-2xl rounded-2xl bg-white p-4 dark:bg-[#1B5E20]">
            <div class="grid gap-3 sm:grid-cols-2">
                <label for="cage-search" class="block text-sm font-bold">
                    {{ __('Search cages') }}
                    <input id="cage-search" wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('Search cages by name...') }}"
                        class="bm-control mt-2 w-full rounded-xl px-3 py-2.5 text-sm">
                </label>
                <label class="block text-sm font-bold">
                    {{ __('Number of birds') }}
                    <select wire:model.live="maxBirdCount"
                        class="bm-control mt-2 w-full rounded-xl px-3 py-2.5 text-sm">
                        <option value="">{{ __('Any number') }}</option>
                        @foreach (range(0, 10) as $count)
                            <option value="{{ $count }}">0–{{ $count }} {{ __('birds') }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-bold">
                    {{ __('Bird type') }}
                    <select wire:model.live="birdType" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5 text-sm">
                        <option value="">{{ __('All bird types') }}</option>
                        @foreach ($birdTypes as $type)
                            <option value="{{ $type }}">{{ __($type) }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="mt-3 flex items-center justify-between gap-3">
                <button type="button" wire:click="clearFilters"
                    class="bm-button-outline rounded-xl px-4 py-2 text-sm font-bold">
                    {{ __('Clear filters') }}
                </button>
                <span wire:loading class="text-xs font-bold text-[#1B5E20]">{{ __('Updating...') }}</span>
            </div>
        </div>
    </div>

    @error('delete')
        <p class="mb-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
            {{ $message }}</p>
    @enderror
    @error('selectedBirdIds')
        <p class="mb-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
            {{ $message }}</p>
    @enderror

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse($cages as $cage)
            @php
                $occupancy =
                    $cage->capacity > 0
                        ? min(100, (int) round(($cage->current_birds_count / $cage->capacity) * 100))
                        : 0;
            @endphp
            <article wire:key="cage-{{ $cage->id }}"
                class="group flex h-[366px] flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-100 transition duration-200 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-sky-950/5 dark:bg-[#1B5E20] dark:ring-slate-800 sm:h-full">
                <div class="h-1.5 bg-gradient-to-r from-sky-400 via-cyan-500 to-emerald-400"></div>
                <div class="flex flex-1 flex-col p-5 max-[375px]:p-4 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-sky-50 text-2xl text-sky-700 ring-1 ring-sky-100 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/20"
                                aria-hidden="true">▤</span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                                    {{ __('Cage') }}</p>
                                <h2 class="truncate text-xl font-black tracking-tight">{{ $cage->name }}</h2>
                            </div>
                        </div>
                        <div class="shrink-0 rounded-2xl bg-slate-50 px-3 py-2 text-right dark:bg-slate-800">
                            <p class="text-lg font-black leading-5">{{ $cage->current_birds_count }}<span
                                    class="text-sm font-semibold text-slate-400">/{{ $cage->capacity }}</span></p>
                            <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                {{ __('birds') }}</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2 text-xs font-semibold max-[375px]:mt-3 max-[375px]:gap-1 max-[375px]:text-[10px]">
                        <span
                            class="rounded-full bg-sky-50 px-3 py-1.5 text-sky-800 dark:bg-sky-500/10 dark:text-sky-200 max-[375px]:px-2 max-[375px]:py-1">{{ __($cage->type ?: 'General cage') }}</span>
                        <span
                            class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-600 dark:bg-slate-800 dark:text-slate-300 max-[375px]:px-2 max-[375px]:py-1">{{ $cage->location ?: __('Location not set') }}</span>
                    </div>

                    <div class="mt-5 max-[375px]:mt-3">
                        <div class="mb-2 flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-500">{{ __('Capacity used') }}</span>
                            <span class="font-bold text-slate-700 dark:text-slate-200">{{ $occupancy }}%</span>
                        </div>
                        <div role="progressbar" aria-label="{{ __('Cage capacity used') }}" aria-valuemin="0"
                            aria-valuemax="100" aria-valuenow="{{ $occupancy }}"
                            class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full bg-gradient-to-r from-sky-400 to-cyan-500 transition-all"
                                style="width: {{ $occupancy }}%"></div>
                        </div>
                    </div>

                    <div class="mt-5 max-[375px]:mt-3">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-sm font-black">{{ __('Assigned birds') }}</h3>
                            <span class="text-xs font-semibold text-slate-400">{{ $cage->current_birds_count }}
                                {{ __('assigned') }}</span>
                        </div>
                        @if ($cage->currentBirds->isNotEmpty())
                            <div class="mt-2 space-y-2">
                                @foreach ($cage->currentBirds->take(3) as $bird)
                                    <div wire:key="cage-{{ $cage->id }}-bird-{{ $bird->id }}"
                                        class="{{ $loop->first ? 'flex' : 'hidden sm:flex' }} min-w-0 items-center gap-3 rounded-2xl bg-slate-50/80 p-2.5 dark:bg-slate-800/70 max-[375px]:gap-2 max-[375px]:p-2">
                                        <span
                                            class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-100 text-sm font-black text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200 max-[375px]:h-8 max-[375px]:w-8">
                                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($bird->name ?: ($bird->ring_number ?: 'B'), 0, 1)) }}
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate text-sm font-bold">{{ $bird->name ?: __('Unnamed bird') }}</span>
                                            <span class="block truncate text-xs text-slate-500">{{ __($bird->species) }} ·
                                                #{{ $bird->ring_number ?: __('No ring') }}</span>
                                        </span>
                                        <span
                                            class="shrink-0 rounded-full px-2 py-1 text-[10px] font-bold {{ $bird->gender === 'Male' ? 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-200' : ($bird->gender === 'Female' ? 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-200' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300') }}">{{ __($bird->gender) }}</span>
                                    </div>
                                @endforeach
                                @if ($cage->current_birds_count > 3)
                                    <p class="hidden px-2 text-xs font-semibold text-slate-500 sm:block">
                                        +{{ $cage->current_birds_count - 3 }} {{ __('more birds') }}</p>
                                @endif
                            </div>
                        @else
                            <p
                                class="mt-2 rounded-2xl border border-dashed border-slate-200 px-3 py-4 text-center text-sm text-slate-400 dark:border-slate-700 max-[375px]:py-3">
                                {{ __('No birds assigned yet') }}</p>
                        @endif
                    </div>

                    <div
                        class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 max-[375px]:gap-2 max-[375px]:pt-3">
                        <a href="{{ route('cages.show', [$cage, 'modal' => 1]) }}"
                            data-modal-url="{{ route('cages.show', [$cage, 'modal' => 1]) }}"
                            data-modal-title="{{ __('Cage') }} {{ $cage->name }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-sky-50 px-3 py-2.5 text-sm font-bold text-sky-800 transition hover:bg-sky-100 dark:bg-sky-500/10 dark:text-sky-200 dark:hover:bg-sky-500/20 max-[375px]:gap-1 max-[375px]:px-2 max-[375px]:py-2 max-[375px]:text-xs">
                            {{ __('View details') }} <span aria-hidden="true">→</span>
                        </a>
                        <div class="flex items-center gap-1 max-[375px]:gap-0">
                            <button type="button" wire:click="openEditModal({{ $cage->id }})"
                                aria-label="{{ __('Edit cage :name', ['name' => $cage->name]) }}"
                                class="rounded-lg px-2.5 py-2 text-xs font-bold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:hover:bg-slate-800 dark:hover:text-white max-[375px]:px-1 max-[375px]:py-1.5 max-[375px]:text-[10px]">{{ __('Edit') }}</button>
                            <a href="{{ route('qr.cage.scan', $cage->qr_token) }}"
                                aria-label="{{ __('View QR profile for cage :name', ['name' => $cage->name]) }}"
                                class="rounded-lg px-2.5 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-500/10 max-[375px]:px-1 max-[375px]:py-1.5 max-[375px]:text-[10px]">{{ __('QR') }}</a>
                            <button type="button" wire:click="deleteCage({{ $cage->id }})"
                                data-swal-confirm="{{ __('Delete this cage?') }}"
                                aria-label="{{ __('Delete cage') }} {{ $cage->name }}"
                                class="rounded-lg px-2.5 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50 dark:hover:bg-rose-500/10 max-[375px]:px-1 max-[375px]:py-1.5 max-[375px]:text-[10px]">{{ __('Delete') }}</button>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div
                class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-14 text-center dark:border-slate-700 dark:bg-[#1B5E20]">
                <span
                    class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-sky-50 text-2xl text-sky-700 dark:bg-sky-500/10 dark:text-sky-300"
                    aria-hidden="true">▤</span>
                <h2 class="mt-4 text-lg font-black">{{ __('No cages found') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Try another search or add your first cage.') }}</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $cages->links() }}</div>

    @if ($showModal)
        <div x-data x-cloak x-show="true"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            wire:keydown.escape="closeModal">
            <section class="w-full max-w-xl rounded-3xl bg-white shadow-2xl dark:bg-[#1B5E20]"
                @click.outside="$wire.closeModal()">
                <header class="flex justify-between border-b p-6 dark:border-slate-800">
                    <h2 class="text-lg font-black">{{ $editingId ? __('Edit cage') : __('Add a cage') }}</h2>
                    <button wire:click="closeModal" aria-label="{{ __('Close') }}"
                        class="bm-compact-control text-2xl text-slate-400">&times;</button>
                </header>
                <form wire:submit="saveCage" class="space-y-5 p-6">
                    <label class="block text-sm font-bold">{{ __('Cage number') }}
                        <input wire:model="name" @if (!$editingId) readonly @endif
                            class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                        <small class="text-rose-600">
                            @error('name')
                                {{ $message }}
                            @enderror
                        </small>
                    </label>
                    <x-record-picker :items="$birds" kind="bird" label="Select birds"
                        wire-model="selectedBirdIds" :selected="$selectedBirdIds" :multiple="true" :available-only="true"
                        placeholder="Search birds..." />
                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="closeModal"
                            class="rounded-xl border px-5 py-3 text-sm font-bold">{{ __('Cancel') }}</button>
                        <button wire:loading.attr="disabled"
                            class="rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white">{{ __('Save cage') }}</button>
                    </div>
                </form>
            </section>
        </div>
    @endif
</div>
