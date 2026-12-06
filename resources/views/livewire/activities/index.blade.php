<div>
    <x-page-hero class="mb-6" eyebrow="Care planner" title="Plan care that keeps your birds thriving"
        description="Keep every care task visible, organized, and easy to complete." icon="check-check">
        <button wire:click="openCreateModal"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9]">
            <i data-lucide="plus" class="h-4 w-4"></i>{{ __('Schedule activity') }}
        </button>
    </x-page-hero>

    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        <div class="rounded-3xl bg-[#1B5E20] p-5 text-white shadow-sm dark:bg-emerald-500">
            <p class="text-xs font-bold uppercase tracking-wider text-white/60">{{ __('Showing') }}</p>
            <p class="mt-3 text-3xl font-black">{{ $activities->total() }}</p>
            <p class="mt-1 text-sm text-white/60">{{ __('activities in your care plan') }}</p>
        </div>
        <div class="rounded-3xl bg-[#E8F5E9] p-5 ring-1 ring-[#A5D6A7] dark:bg-green-500/10 dark:ring-green-500/20">
            <p class="text-xs font-bold uppercase tracking-wider text-[#1B5E20]/70 dark:text-green-300/70">{{ __('Pending') }}</p>
            <p class="mt-3 text-3xl font-black text-[#1B5E20] dark:text-green-300">
                {{ $activities->where('status', 'Pending')->count() }}</p>
            <p class="mt-1 text-sm text-[#1B5E20]/70 dark:text-green-300/70">{{ __('tasks on this page') }}</p>
        </div>
        <div
            class="rounded-3xl bg-emerald-50 p-5 ring-1 ring-emerald-100 dark:bg-emerald-500/10 dark:ring-emerald-500/20">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700/70 dark:text-emerald-300/70">{{ __('Completed') }}
            </p>
            <p class="mt-3 text-3xl font-black text-emerald-700 dark:text-emerald-300">
                {{ $activities->where('status', 'Completed')->count() }}</p>
            <p class="mt-1 text-sm text-emerald-700/70 dark:text-emerald-300/70">{{ __('tasks on this page') }}</p>
        </div>
    </div>

    <div x-data="{ open: false }" class="relative mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @if ($search)
                    <span
                        class="bm-chip inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-bold">“{{ $search }}”
                        <button wire:click="$set('search', '')" aria-label="{{ __('Remove search') }}">×</button></span>
                @endif
                @if ($statusFilter)
                    <span
                        class="bm-chip inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-bold">{{ __($statusFilter) }}
                        <button wire:click="$set('statusFilter', '')" aria-label="{{ __('Remove status') }}">×</button></span>
                @endif
                @if ($typeFilter)
                    <span
                        class="bm-chip inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-bold">{{ __($typeFilter) }}
                        <button wire:click="$set('typeFilter', '')" aria-label="{{ __('Remove type') }}">×</button></span>
                @endif
            </div>
            <button type="button" @click="open = !open"
                class="bm-button-outline inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-black transition">
                <i data-lucide="sliders-horizontal" class="h-4 w-4"></i> {{ __('Filters') }}
                @if ($search || $statusFilter || $typeFilter)
                    <span
                        class="grid h-5 min-w-5 place-items-center rounded-full bg-[#66BB6A] px-1 text-[10px] text-white">{{ collect([$search, $statusFilter, $typeFilter])->filter()->count() }}</span>
                @endif
            </button>
        </div>
        <div x-cloak x-show="open" x-transition.origin.top.end @click.outside="open = false"
            class="bm-filter-panel absolute end-0 top-12 z-30 w-full max-w-xl rounded-2xl bg-white p-4 dark:bg-[#1B5E20]">
            <div class="grid gap-3 sm:grid-cols-[1fr_11rem_11rem]">
                <label class="relative"><i data-lucide="search"
                        class="pointer-events-none absolute start-3 top-3 h-4 w-4 text-slate-400"></i><input
                        wire:model.live.debounce.300ms="search" placeholder="{{ __('Search activities...') }}"
                        class="bm-control w-full rounded-xl py-2.5 ps-10 pe-3 text-sm"></label>
                <select wire:model.live="statusFilter" class="bm-control rounded-xl px-3 py-2.5 text-sm font-semibold">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach (['Pending', 'Completed', 'Cancelled'] as $status)
                        <option value="{{ $status }}">{{ __($status) }}</option>
                    @endforeach
                </select>
                <select wire:model.live="typeFilter" class="bm-control rounded-xl px-3 py-2.5 text-sm font-semibold">
                    <option value="">{{ __('All types') }}</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}">{{ __($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mt-4 flex justify-between gap-2 border-t border-[#A5D6A7]/50 pt-3"><button type="button"
                    @click="open = false"
                    class="bm-button-outline rounded-xl px-3 py-2 text-xs font-bold">{{ __('Close') }}</button><button
                    type="button" wire:click="resetFilters" @click="open = false"
                    class="rounded-xl bg-[#E8F5E9] px-3 py-2 text-xs font-bold text-[#1B5E20]">{{ __('Reset all') }}</button></div>
        </div>
    </div>

    <div
        class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
        <div
            class="hidden grid-cols-[7rem_1fr_auto_auto] gap-5 border-b border-slate-100 px-6 py-4 text-[11px] font-black uppercase tracking-wider text-slate-400 dark:border-slate-800 md:grid">
            <span>{{ __('When') }}</span><span>{{ __('Activity') }}</span><span>{{ __('Status') }}</span><span>{{ __('Actions') }}</span>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($activities as $activity)
                @php
                    $overdue = $activity->status === 'Pending' && $activity->starts_at->isPast();
                    $statusClasses =
                        $activity->status === 'Completed'
                            ? 'bg-[#E8F5E9] text-[#1B5E20] dark:bg-green-500/15 dark:text-green-300'
                            : ($activity->status === 'Cancelled' || $overdue
                                ? 'bg-[#A5D6A7]/40 text-[#1B5E20] dark:bg-green-700/20 dark:text-green-200'
                                : 'bg-[#E8F5E9] text-[#1B5E20] dark:bg-green-500/15 dark:text-green-300');
                @endphp
                <div
                    class="group grid gap-4 px-5 py-5 transition hover:bg-slate-50/80 dark:hover:bg-slate-800/40 md:grid-cols-[7rem_1fr_auto_auto] md:items-center md:gap-5 md:px-6">
                    <div class="flex items-center gap-3 md:block">
                        <span
                            class="grid h-10 w-10 place-items-center rounded-xl bg-slate-100 text-xs font-black text-slate-500 dark:bg-slate-800 dark:text-slate-300 md:hidden">◷</span>
                        <div>
                            <p class="font-black text-slate-800 dark:text-white">
                                {{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'j F' : 'M j') }}</p>
                            <p class="text-xs font-semibold text-slate-400">{{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'g:i a' : 'g:i A') }}
                            </p>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p class="truncate font-black text-slate-800 dark:text-white">{{ $activity->title }}</p>
                        <p class="mt-1 truncate text-sm text-slate-500"><span
                                class="font-semibold text-slate-600 dark:text-slate-300">{{ __('Bird:') }}</span>
                            {{ $activity->birds->map(fn($bird) => $bird->name ?: $bird->ring_number)->filter()->join(', ') ?: __('None') }}
                            <span class="mx-1 text-slate-300">·</span> <span
                                class="font-semibold text-slate-600 dark:text-slate-300">{{ __('Cage:') }}</span>
                            {{ $activity->cages->pluck('name')->join(', ') ?: __('None') }}
                        </p>
                    </div>
                    <span
                        class="w-fit rounded-full px-3 py-1.5 text-xs font-black {{ $statusClasses }}">{{ $overdue ? __('Overdue') : __($activity->status) }}</span>
                    <div class="flex items-center gap-3 text-xs font-black">
                        <button wire:click="openEditModal({{ $activity->id }})"
                            class="text-slate-500 transition hover:text-emerald-600">{{ __('Edit') }}</button>
                        @if ($activity->usesDailyStatuses())
                            <a href="{{ route('calendar') }}"
                                class="text-emerald-600 transition hover:text-emerald-700">{{ __('Complete days in calendar') }}</a>
                        @elseif ($activity->status !== 'Completed')
                            <button wire:click="markCompleted({{ $activity->id }})"
                                class="text-emerald-600 transition hover:text-emerald-700">{{ __('Complete') }}</button>
                        @endif
                        <button wire:click="deleteActivity({{ $activity->id }})" data-swal-confirm="{{ __('Delete this activity?') }}"
                            class="text-rose-500 transition hover:text-rose-700">{{ __('Delete') }}</button>
                    </div>
                </div>
            @empty
                <div class="px-6 py-16 text-center">
                    <div
                        class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-2xl text-emerald-500 dark:bg-emerald-500/10">
                        ✓</div>
                    <h3 class="mt-4 font-black">{{ __('No activities found') }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ __('Schedule your next care task to get started.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
    <div class="mt-6">{{ $activities->links() }}</div>

    @if ($showModal)
        <div x-data x-cloak x-show="true" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
            wire:keydown.escape="closeModal">
            <section class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-3xl bg-white shadow-2xl dark:bg-[#1B5E20]"
                @click.outside="$wire.closeModal()">
                <header
                    class="flex items-center justify-between border-b border-slate-100 bg-slate-50/80 px-6 py-5 dark:border-slate-800 dark:bg-[#1B5E20]">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-emerald-600">{{ __('Care planner') }}</p>
                        <h2 class="mt-1 text-xl font-black">{{ $editingId ? __('Edit activity') : __('Create activity') }}
                        </h2>
                    </div>
                    <button wire:click="closeModal"
                        class="grid h-9 w-9 place-items-center rounded-xl text-xl text-slate-400 transition hover:bg-slate-200 hover:text-slate-700 dark:hover:bg-slate-800">&times;</button>
                </header>
                <form wire:submit="saveActivity" class="space-y-5 p-6">
                    <label class="block text-sm font-bold">{{ __('Title') }}
                        <input wire:model="title" placeholder="{{ __('e.g. Clean the cage') }}"
                            class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800"><small
                            class="mt-1 block text-xs text-rose-600">
                            @error('title')
                                {{ $message }}
                            @enderror
                        </small></label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm font-bold">{{ __('Starts at') }}
                            <input required type="datetime-local" wire:model="startsAt"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                            <small class="mt-1 block text-xs text-rose-600">
                                @error('startsAt')
                                    {{ $message }}
                                @enderror
                            </small>
                        </label>
                        <label class="block text-sm font-bold">{{ __('Ends at') }} <span
                                class="font-normal text-slate-400">({{ __('optional') }})</span>
                            <input type="datetime-local" wire:model="endsAt"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                            <small class="mt-1 block text-xs text-slate-400">{{ __('Leave blank for a single-day activity.') }}</small>
                            <small class="mt-1 block text-xs text-rose-600">
                                @error('endsAt')
                                    {{ $message }}
                                @enderror
                            </small>
                        </label>
                    </div>
                    <label class="block text-sm font-bold">{{ __('Repeat type') }}
                        <select wire:model.live="recurrenceType"
                            class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                            <option value="none">{{ __('Does not repeat') }}</option>
                            <option value="weekly">{{ __('Weekly Schedule') }}</option>
                            <option value="monthly">{{ __('Monthly') }}</option>
                        </select>
                    </label>
                    @if ($recurrenceType === 'weekly')
                        <div>
                            <p class="mb-2 text-sm font-bold">{{ __('Select weekdays') }}</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $index => $day)
                                    <label class="rounded-xl bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
                                        <input type="checkbox" wire:model="weekdays" value="{{ $index + 1 }}" class="me-1">
                                        {{ __($day) }}
                                    </label>
                                @endforeach
                            </div>
                            @error('weekdays')
                                <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                    @if ($recurrenceType !== 'none')
                        <label class="block text-sm font-bold">{{ __('Repeat end date') }}
                            <input required type="date" min="{{ substr($startsAt, 0, 10) }}" wire:model="endsOn"
                                class="mt-2 w-full rounded-2xl border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800">
                            <small class="mt-1 block text-xs text-rose-600">
                                @error('endsOn')
                                    {{ $message }}
                                @enderror
                            </small>
                        </label>
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-record-picker :items="$birds" kind="bird" label="Related birds" wire-model="birdIds"
                            :selected="$birdIds" :multiple="true" placeholder="Search birds..." />
                        <x-record-picker :items="$cages" kind="cage" label="Related cages" wire-model="cageIds"
                            :selected="$cageIds" :multiple="true" placeholder="Search cages or birds..." />
                    </div>
                    <div class="flex justify-end gap-3 border-t border-slate-100 pt-5 dark:border-slate-800"><button
                            type="button" wire:click="closeModal"
                            class="rounded-2xl border border-slate-200 px-5 py-3 text-sm font-black text-slate-600 dark:border-slate-700 dark:text-slate-300">{{ __('Cancel') }}</button><button
                            wire:loading.attr="disabled"
                            class="rounded-2xl bg-emerald-500 px-5 py-3 text-sm font-black text-white shadow-lg shadow-emerald-500/20 transition hover:bg-emerald-600"><span
                                wire:loading.remove wire:target="saveActivity">{{ __('Save activity') }}</span><span wire:loading
                                wire:target="saveActivity">{{ __('Saving...') }}</span></button></div>
                </form>
            </section>
        </div>
    @endif
</div>
