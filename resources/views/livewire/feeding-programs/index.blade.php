<div x-data="{ toast: null }" @notify.window="toast = $event.detail; setTimeout(() => toast = null, 3500)">
    <div x-cloak x-show="toast" class="fixed end-5 top-5 z-[70] rounded-2xl bg-[#1B5E20] px-5 py-3 text-sm font-bold text-white shadow-xl" x-text="toast?.message"></div>

    @unless ($modalOnly)
    <x-page-hero class="mb-6" eyebrow="Daily care" title="Keep every meal on schedule"
        description="Plan weekly meals and recurring care using dates only." icon="utensils">
        <button wire:click="openCreateFood"
            class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20">
            <i data-lucide="plus" class="h-4 w-4"></i>{{ __('Food Items') }}
        </button>
        <button wire:click="openCreateProgram"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9]">
            <i data-lucide="plus" class="h-4 w-4"></i>{{ __('Add Program') }}
        </button>
    </x-page-hero>

    <div class="mb-6 grid gap-4 md:grid-cols-3">
        <div class="rounded-3xl bg-[#1B5E20] p-5 text-white"><p class="text-xs font-bold uppercase tracking-wider text-white/60">{{ __('Today') }}</p><p class="mt-3 text-3xl font-black">{{ $todayOccurrences->count() }}</p><p class="mt-1 text-sm text-white/70">{{ $todayOccurrences->where('status', 'completed')->count() }} {{ __('Completed') }}</p></div>
        <div class="rounded-3xl bg-[#E8F5E9] p-5 ring-1 ring-[#A5D6A7]"><p class="text-xs font-bold uppercase tracking-wider text-[#1B5E20]/70">{{ __('Active programs') }}</p><p class="mt-3 text-3xl font-black text-[#1B5E20]">{{ $programs->where('status', 'active')->count() }}</p><p class="mt-1 text-sm text-[#1B5E20]/70">{{ $programs->where('status', 'paused')->count() }} {{ __('Paused') }}</p></div>
        <div class="rounded-3xl bg-white p-5 ring-1 ring-[#A5D6A7]"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('Upcoming this week') }}</p><p class="mt-3 text-3xl font-black text-[#1B5E20]">{{ $occurrences->count() }}</p><p class="mt-1 text-sm text-slate-500">{{ $foodCatalog->count() }} {{ __('Food Items') }}</p></div>
    </div>

    <section class="mb-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div><p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Weekly Schedule') }}</p><h3 class="mt-1 text-xl font-black">{{ $week->translatedFormat(app()->isLocale('ar') ? 'j F' : 'M j') }} – {{ $week->copy()->endOfWeek()->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</h3></div>
            <div class="flex gap-2"><button wire:click="$set('weekStart', '{{ $week->copy()->subWeek()->toDateString() }}')" class="bm-button-outline rounded-xl px-3 py-2 text-sm font-bold" aria-label="{{ __('Previous week') }}">‹</button><button wire:click="$set('weekStart', '{{ now()->startOfWeek()->toDateString() }}')" class="bm-button-outline rounded-xl px-3 py-2 text-sm font-bold">{{ __('Today') }}</button><button wire:click="$set('weekStart', '{{ $week->copy()->addWeek()->toDateString() }}')" class="bm-button-outline rounded-xl px-3 py-2 text-sm font-bold" aria-label="{{ __('Next week') }}">›</button></div>
        </div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-7">
            @foreach(range(1, 7) as $day)
                @php
                    $date = $week->copy()->startOfWeek()->addDays($day - 1);
                    $dayItems = $occurrences->filter(fn ($occurrence) => $occurrence->scheduled_for->isSameDay($date));
                @endphp
                <button type="button" wire:key="planner-day-{{ $date->toDateString() }}" wire:click="openDay('{{ $date->toDateString() }}')" class="min-h-36 rounded-2xl bg-[#E8F5E9]/50 p-3 text-start ring-1 ring-[#A5D6A7]/70 transition hover:-translate-y-0.5 hover:bg-[#E8F5E9] hover:shadow-md {{ $date->isToday() ? 'ring-2 ring-[#66BB6A]' : '' }}">
                    <div class="mb-3 flex items-start justify-between"><div><p class="text-xs font-black uppercase text-[#1B5E20]">{{ __($date->format('l')) }}</p><p class="text-lg font-black">{{ $date->format('j') }}</p></div><span class="grid h-7 w-7 place-items-center rounded-lg bg-white text-[#1B5E20] shadow-sm">+</span></div>
                    @forelse($dayItems->take(4) as $occurrence)
                        <div wire:key="day-occurrence-{{ $occurrence->id }}" class="mb-2 rounded-xl bg-white p-2 shadow-sm"><p class="truncate text-xs font-black text-[#1B5E20]">{{ app()->isLocale('ar') && $occurrence->food?->name_ar ? $occurrence->food->name_ar : ($occurrence->food?->name ?? $occurrence->item?->food_name) }}</p><p class="mt-1 truncate text-[10px] text-slate-500">{{ $occurrence->program?->name }}</p></div>
                    @empty
                        <p class="text-xs text-slate-400">{{ __('No feeding planned') }}</p>
                    @endforelse
                    @if($dayItems->count() > 4)<p class="text-[10px] font-bold text-[#1B5E20]">+ {{ $dayItems->count() - 4 }} {{ __('more programs') }}</p>@endif
                </button>
            @endforeach
        </div>
    </section>

    <section class="mb-6 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Recurring Schedule') }}</p><h3 class="mt-1 text-xl font-black">{{ __('Programs') }}</h3></div><div class="flex gap-2"><input wire:model.live.debounce.300ms="search" placeholder="{{ __('Search programs...') }}" class="bm-control rounded-xl px-3 py-2 text-sm"><select wire:model.live="statusFilter" class="bm-control rounded-xl px-3 py-2 text-sm"><option value="">{{ __('All statuses') }}</option><option value="active">{{ __('Active') }}</option><option value="paused">{{ __('Paused') }}</option></select></div></div>
        <div class="divide-y divide-[#A5D6A7]/40">
            @forelse($programs as $program)
                <div wire:key="program-{{ $program->id }}" wire:click="openProgramDetails({{ $program->id }})" role="button" tabindex="0" class="flex cursor-pointer flex-wrap items-center gap-4 rounded-2xl py-4 transition hover:bg-[#E8F5E9]/50">
                    <div class="grid h-10 w-10 place-items-center rounded-xl bg-[#E8F5E9] text-[#1B5E20]">↻</div><div class="min-w-0 flex-1"><p class="font-black">{{ $program->name }}</p><p class="text-xs text-slate-500">{{ __(str_replace('_', ' ', ucfirst($program->recurrence_type))) }} · {{ __('Start Date') }} {{ $program->starts_on->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }} · {{ $program->items->map(fn ($item) => app()->isLocale('ar') && $item->food?->name_ar ? $item->food->name_ar : ($item->food?->name ?? $item->food_name))->join(', ') }}</p></div><span class="rounded-full bg-[#E8F5E9] px-2.5 py-1 text-[10px] font-bold text-[#1B5E20]">{{ __($program->status === 'active' ? 'Active' : 'Paused') }}</span><button wire:click.stop="openEditProgram({{ $program->id }})" class="text-xs font-bold text-[#1B5E20]">{{ __('Edit') }}</button><button wire:click.stop="toggleProgram({{ $program->id }})" class="text-xs font-bold text-slate-500">{{ __($program->status === 'active' ? 'Pause' : 'Resume') }}</button><button wire:click.stop="deleteProgram({{ $program->id }})" data-swal-confirm="{{ __('Delete this program?') }}" class="text-xs font-bold text-rose-600">{{ __('Delete') }}</button>
                </div>
            @empty<p class="py-8 text-center text-sm text-slate-500">{{ __('No feeding programs yet.') }}</p>@endforelse
        </div>
    </section>

    <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-[#A5D6A7]/70">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Food Items Database') }}</p><h3 class="mt-1 text-xl font-black">{{ $foodCatalog->count() }} {{ __('Food Items') }}</h3></div><div class="flex flex-wrap gap-2"><input wire:model.live.debounce.300ms="foodSearch" placeholder="{{ __('Search food items...') }}" class="bm-control rounded-xl px-3 py-2 text-sm"><select wire:model.live="foodCategoryFilter" class="bm-control rounded-xl px-3 py-2 text-sm"><option value="">{{ __('All categories') }}</option>@foreach($foodCategories as $category)<option value="{{ $category }}">{{ __($category) }}</option>@endforeach</select></div></div>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @forelse($foodCatalog as $food)
                <div wire:key="food-{{ $food->id }}" class="rounded-2xl bg-[#E8F5E9]/50 p-4 ring-1 ring-[#A5D6A7]/50"><div class="flex items-start justify-between gap-3"><div><p class="font-black text-[#1B5E20]">{{ app()->isLocale('ar') && $food->name_ar ? $food->name_ar : $food->name }}</p><p class="text-xs text-slate-500">{{ app()->isLocale('ar') ? $food->name : $food->name_ar }} · {{ __($food->category) }}</p></div><span class="rounded-full px-2 py-1 text-[10px] font-bold {{ $food->active ? 'bg-[#E8F5E9] text-[#1B5E20]' : 'bg-slate-100 text-slate-500' }}">{{ __($food->active ? 'Active' : 'Inactive') }}</span></div>@unless ($food->is_global)<div class="mt-3 flex gap-3 text-xs font-bold"><button wire:click="editFood({{ $food->id }})" class="text-[#1B5E20]">{{ __('Edit') }}</button><button wire:click="deleteFood({{ $food->id }})" data-swal-confirm="{{ __('Delete or archive this food item?') }}" class="text-rose-600">{{ __('Delete') }}</button></div>@endunless</div>
            @empty<p class="py-8 text-center text-sm text-slate-500">{{ __('No food items found.') }}</p>@endforelse
        </div>
    </section>
    @endunless

    @if (! $modalOnly && $showDayModal)
        @php $selectedDay = \Illuminate\Support\Carbon::parse($selectedDate); $dayPrograms = $occurrences->filter(fn ($occurrence) => $occurrence->scheduled_for->isSameDay($selectedDay))->groupBy('feeding_program_id'); @endphp
        <div x-cloak x-show="true" class="fixed inset-0 z-50 flex items-center justify-center bg-[#1B5E20]/60 p-4"
            wire:keydown.escape="closeDetails">
            <section class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white shadow-2xl"
                @click.outside="$wire.closeDetails()">
                <header class="sticky top-0 z-10 flex justify-between border-b border-[#A5D6A7]/50 bg-white/95 p-6 backdrop-blur">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Scheduled feeding') }}</p>
                        <h2 class="mt-1 text-xl font-black">
                            {{ __($selectedDay->format('l')) }}, {{ $selectedDay->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}
                        </h2>
                    </div>
                    <button wire:click="closeDetails" class="bm-compact-control text-2xl text-slate-400"
                        aria-label="{{ __('Close') }}">×</button>
                </header>
                <div class="space-y-4 p-6">
                    @forelse($dayPrograms as $programOccurrences)
                        <article class="rounded-2xl bg-[#E8F5E9]/50 p-4 ring-1 ring-[#A5D6A7]/60">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-black text-[#1B5E20]">{{ $programOccurrences->first()->program?->name }}</h3>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ __(str_replace('_', ' ', ucfirst($programOccurrences->first()->program?->recurrence_type))) }}
                                        · {{ __($programOccurrences->first()->program?->status === 'active' ? 'Active' : 'Paused') }}
                                    </p>
                                </div>
                                <button wire:click="openProgramDetails({{ $programOccurrences->first()->feeding_program_id }})"
                                    class="text-xs font-bold text-[#1B5E20]">{{ __('View details') }}</button>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach($programOccurrences as $occurrence)
                                    <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold">
                                        {{ app()->isLocale('ar') && $occurrence->food?->name_ar
                                            ? $occurrence->food->name_ar
                                            : ($occurrence->food?->name ?? $occurrence->item?->food_name) }}
                                    </span>
                                @endforeach
                            </div>
                            <p class="mt-3 text-xs text-slate-500">
                                {{ __('Assigned to') }}:
                                {{ $programOccurrences->first()->birds->pluck('name')->filter()->merge($programOccurrences->first()->cages->pluck('name'))->join(', ') ?: __('Unassigned') }}
                            </p>
                        </article>
                    @empty
                        <p class="py-8 text-center text-sm text-slate-500">{{ __('No feeding planned') }}</p>
                    @endforelse
                </div>
            </section>
        </div>
    @endif

    @if (! $modalOnly && $showProgramDetailsModal && $selectedProgram)
        <div x-cloak x-show="true" class="fixed inset-0 z-50 flex items-center justify-center bg-[#1B5E20]/60 p-4"
            wire:keydown.escape="closeDetails">
            <section class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white shadow-2xl"
                @click.outside="$wire.closeDetails()">
                <header class="sticky top-0 z-10 flex justify-between border-b border-[#A5D6A7]/50 bg-white/95 p-6 backdrop-blur">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Program details') }}</p>
                        <h2 class="mt-1 text-xl font-black">{{ $selectedProgram->name }}</h2>
                    </div>
                    <button wire:click="closeDetails" class="text-2xl text-slate-400" aria-label="{{ __('Close') }}">×</button>
                </header>
                <div class="space-y-5 p-6">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-bold text-slate-500">{{ __('Repeat type') }}</p>
                            <p class="font-bold">
                                {{ __(str_replace('_', ' ', ucfirst($selectedProgram->recurrence_type))) }}
                                @if($selectedProgram->interval_number) · {{ $selectedProgram->interval_number }} @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500">{{ __('Status') }}</p>
                            <p class="font-bold text-[#1B5E20]">{{ __($selectedProgram->status === 'active' ? 'Active' : 'Paused') }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500">{{ __('Start Date') }}</p>
                            <p class="font-bold">{{ $selectedProgram->starts_on->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500">{{ __('End Date') }}</p>
                            <p class="font-bold">{{ $selectedProgram->ends_on?->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') ?? __('No end date') }}</p>
                        </div>
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-bold text-slate-500">{{ __('Selected weekdays') }}</p>
                        <p class="font-bold">
                            {{ collect($selectedProgram->weekdays ?? [])->map(fn ($day) => __(date('l', strtotime('Monday +'.((int) $day - 1).' days'))))->join(', ') ?: __('Every day') }}
                        </p>
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-bold text-slate-500">{{ __('Food Items') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($selectedProgram->items as $item)
                                <span class="rounded-full bg-[#E8F5E9] px-3 py-1 text-xs font-bold text-[#1B5E20]">
                                    {{ app()->isLocale('ar') && $item->food?->name_ar
                                        ? $item->food->name_ar
                                        : ($item->food?->name ?? $item->food_name) }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-bold text-slate-500">{{ __('Assigned birds and cages') }}</p>
                        <p class="font-bold">
                            {{ $selectedProgram->birds->pluck('name')->filter()->merge($selectedProgram->cages->pluck('name'))->join(', ') ?: __('Unassigned') }}
                        </p>
                    </div>
                    <div>
                        <p class="mb-2 text-xs font-bold text-slate-500">{{ __('Upcoming scheduled feeding days') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @forelse($upcomingOccurrences->unique('scheduled_for') as $occurrence)
                                <span class="rounded-full bg-[#E8F5E9] px-3 py-1 text-xs font-bold text-[#1B5E20]">
                                    {{ $occurrence->scheduled_for->translatedFormat(app()->isLocale('ar') ? 'j F' : 'M j') }}
                                </span>
                            @empty
                                <span class="text-sm text-slate-500">{{ __('No upcoming feeding days.') }}</span>
                            @endforelse
                        </div>
                    </div>
                    @if($selectedProgram->notes)
                        <div>
                            <p class="mb-1 text-xs font-bold text-slate-500">{{ __('Notes') }}</p>
                            <p class="whitespace-pre-line text-sm">{{ $selectedProgram->notes }}</p>
                        </div>
                    @endif
                    <div class="flex flex-wrap justify-end gap-3">
                        <button wire:click="openEditProgram({{ $selectedProgram->id }})"
                            class="bm-button-primary rounded-xl px-4 py-2.5 text-sm font-bold">{{ __('Edit program') }}</button>
                        <button wire:click="toggleProgram({{ $selectedProgram->id }})"
                            class="bm-button-outline rounded-xl px-4 py-2.5 text-sm font-bold">
                            {{ __($selectedProgram->status === 'active' ? 'Pause program' : 'Resume program') }}
                        </button>
                        <button wire:click="deleteProgram({{ $selectedProgram->id }})"
                            data-swal-confirm="{{ __('Delete this program?') }}"
                            class="rounded-xl px-4 py-2.5 text-sm font-bold text-rose-600">{{ __('Delete') }}</button>
                    </div>
                </div>
            </section>
        </div>
    @endif

    @if($showProgramModal)
        <div x-cloak x-show="true" class="fixed inset-0 z-50 flex items-center justify-center bg-[#1B5E20]/60 p-4" wire:keydown.escape="closeProgramModal"><section class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-3xl bg-white shadow-2xl" @click.outside="$wire.closeProgramModal()"><header class="sticky top-0 z-10 flex justify-between border-b border-[#A5D6A7]/50 bg-white/95 p-6 backdrop-blur"><div><p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Feeding Program') }}</p><h2 class="mt-1 text-xl font-black">{{ __($editingProgramId ? 'Edit Program' : 'Add Program') }}</h2></div><button wire:click="closeProgramModal" class="text-2xl text-slate-400" aria-label="{{ __('Close') }}">×</button></header><form wire:submit="saveProgram" class="space-y-5 p-6"><div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-bold">{{ __('Program name') }}<input wire:model="programName" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"></label><label class="text-sm font-bold">{{ __('Repeat type') }}<select wire:model.live="recurrenceType" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"><option value="weekly">{{ __('Weekly Schedule') }}</option><option value="daily">{{ __('Every day') }}</option><option value="weekdays">{{ __('Specific weekdays') }}</option><option value="every_days">{{ __('Every X days') }}</option><option value="every_weeks">{{ __('Every X weeks') }}</option><option value="every_months">{{ __('Every X months') }}</option></select></label><label class="text-sm font-bold">{{ __('Start Date') }}<input type="date" wire:model="startsOn" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"></label><label class="text-sm font-bold">{{ __('End Date') }} ({{ __('Optional') }})<input type="date" wire:model="endsOn" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"></label>@if(in_array($recurrenceType, ['every_days', 'every_weeks', 'every_months']))<label class="text-sm font-bold">{{ __('Repeat Every') }}<input type="number" min="1" wire:model="intervalNumber" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"></label>@endif</div>@if(in_array($recurrenceType, ['weekly', 'weekdays']))<div><p class="mb-2 text-sm font-bold">{{ __('Select weekdays') }}</p><div class="flex flex-wrap gap-2">@foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day => $label)<label class="rounded-xl bg-[#E8F5E9] px-3 py-2 text-xs font-bold text-[#1B5E20]"><input type="checkbox" wire:model="weekdays" value="{{ $day + 1 }}" class="me-1">{{ __($label) }}</label>@endforeach</div>@error('weekdays')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror</div>@endif<div><div class="mb-2 flex items-center justify-between"><p class="text-sm font-bold">{{ __('Food Items') }}</p><button type="button" wire:click="addItem" class="text-xs font-bold text-[#1B5E20]">+ {{ __('Add food item') }}</button></div><div class="mb-3 flex flex-wrap gap-2"><input wire:model.live.debounce.250ms="foodSearch" placeholder="{{ __('Search food items...') }}" class="bm-control min-w-48 flex-1 rounded-xl px-3 py-2 text-sm"><select wire:model.live="foodCategoryFilter" class="bm-control rounded-xl px-3 py-2 text-sm"><option value="">{{ __('All categories') }}</option>@foreach($foodCategories as $category)<option value="{{ $category }}">{{ __($category) }}</option>@endforeach</select><button type="button" wire:click="openCreateFood" class="bm-button-outline rounded-xl px-3 py-2 text-xs font-bold">+ {{ __('New food') }}</button></div><div class="space-y-3">@foreach($items as $index => $item)<div wire:key="food-item-{{ $index }}" class="grid gap-2 rounded-2xl bg-[#E8F5E9]/50 p-3 sm:grid-cols-[1fr_auto]"><select wire:model="items.{{ $index }}.food_id" class="bm-control rounded-xl px-3 py-2 text-sm"><option value="">{{ __('Choose food') }}</option>@foreach($foods as $food)<option value="{{ $food->id }}">{{ __($food->category) }} - {{ $food->name }}{{ $food->name_ar ? ' / '.$food->name_ar : '' }}</option>@endforeach</select><button type="button" wire:click="removeItem({{ $index }})" class="text-slate-500" aria-label="{{ __('Delete') }}">×</button></div>@endforeach</div>@error('items')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror</div>        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                @unless ($lockContextRelationships)
                    <div class="mb-2 flex gap-3 text-xs">
                        <button type="button" wire:click="selectAllBirds" class="font-bold text-[#1B5E20]">{{ __('Select all') }}</button>
                        <button type="button" wire:click="clearBirds" class="text-slate-500">{{ __('Clear') }}</button>
                    </div>
                @endunless
                <x-record-picker :items="$birds" kind="bird" label="{{ __('Select Birds') }}"
                    wire-model="selectedBirdIds" :selected="$selectedBirdIds" :multiple="true"
                    :placeholder="__('Search birds...')" :disabled="$lockContextRelationships" />
            </div>
            <div>
                @unless ($lockContextRelationships)
                    <div class="mb-2 flex gap-3 text-xs">
                        <button type="button" wire:click="selectAllCages" class="font-bold text-[#1B5E20]">{{ __('Select all') }}</button>
                        <button type="button" wire:click="clearCages" class="text-slate-500">{{ __('Clear') }}</button>
                    </div>
                @endunless
                <x-record-picker :items="$cages" kind="cage" label="{{ __('Select Cages') }}"
                    wire-model="selectedCageIds" :selected="$selectedCageIds" :multiple="true"
                    :placeholder="__('Search cages...')" :disabled="$lockContextRelationships" />
            </div>
        </div><label class="text-sm font-bold">{{ __('Notes') }}<textarea wire:model="programNotes" rows="2" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"></textarea></label><div class="flex justify-end gap-3"><button type="button" wire:click="closeProgramModal" class="bm-button-outline rounded-xl px-4 py-2.5 text-sm font-bold">{{ __('Cancel') }}</button><button class="bm-button-primary rounded-xl px-4 py-2.5 text-sm font-bold">{{ __('Save') }}</button></div></form></section></div>
    @endif

    @if($showFoodModal)
        <div x-cloak x-show="true" class="fixed inset-0 z-[60] flex items-center justify-center bg-[#1B5E20]/60 p-4"><section class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl"><header class="mb-5 flex justify-between"><div><p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Food Items Database') }}</p><h2 class="mt-1 text-xl font-black">{{ __($editingFoodId ? 'Edit food item' : 'Add food item') }}</h2></div><button wire:click="$set('showFoodModal', false)" class="text-2xl text-slate-400" aria-label="{{ __('Close') }}">×</button></header><form wire:submit="saveFood" class="space-y-4"><label class="text-sm font-bold">{{ __('Food name') }}<input wire:model="foodName" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5">@error('foodName')<small class="text-rose-600">{{ $message }}</small>@enderror</label><label class="text-sm font-bold">{{ __('Arabic name') }}<input wire:model="foodNameAr" dir="rtl" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"></label><label class="text-sm font-bold">{{ __('Category') }}<input wire:model="foodCategory" list="food-categories" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"><datalist id="food-categories">@foreach($foodCategories as $category)<option value="{{ $category }}">{{ __($category) }}</option>@endforeach</datalist></label><label class="text-sm font-bold">{{ __('Description') }}<textarea wire:model="foodDescription" rows="2" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"></textarea></label><label class="text-sm font-bold">{{ __('Notes') }}<textarea wire:model="foodNotes" rows="2" class="bm-control mt-2 w-full rounded-xl px-3 py-2.5"></textarea></label><div class="flex justify-end gap-3"><button type="button" wire:click="$set('showFoodModal', false)" class="bm-button-outline rounded-xl px-4 py-2.5 text-sm font-bold">{{ __('Cancel') }}</button><button class="bm-button-primary rounded-xl px-4 py-2.5 text-sm font-bold">{{ __('Save') }}</button></div></form></section></div>
    @endif
</div>
