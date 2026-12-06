@extends('layouts.app', ['heading' => 'Your aviary at a glance'])
@section('content')
    <x-page-hero class="mb-6" eyebrow="Overview" title="Your flock, cared for at a glance"
        description="A clear view of today’s care, upcoming activities, and breeding progress."
        icon="layout-dashboard">
        <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-sm font-bold ring-1 ring-inset ring-white/15">
            <i data-lucide="calendar-days" class="h-4 w-4"></i>
            {{ now()->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}
        </span>
        <a href="{{ route('activities.create') }}" data-modal-url="{{ route('activities.create', ['modal' => 1]) }}"
            data-modal-title="{{ __('Create activity') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9]">
            <i data-lucide="plus" class="h-4 w-4"></i>{{ __('Schedule activity') }}
        </a>
    </x-page-hero>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['Total birds', $birdCount, 'bg-emerald-500', 'birds.index', 'bird'], ['Total cages', $cageCount, 'bg-sky-500', 'cages.index', 'warehouse'], ['Occupied cages', $occupiedCages, 'bg-violet-500', 'cages.index', 'layers-3'], ['Open capacity', $availableCapacity, 'bg-amber-500', 'cages.index', 'scan-line']] as [$label, $value, $color, $link, $icon])
            <a href="{{ route($link) }}"
                class="group rounded-3xl bg-white p-5 shadow-sm ring-1 ring-slate-100 transition hover:-translate-y-1 hover:shadow-lg dark:bg-[#1B5E20] dark:ring-slate-800">
                <div class="mb-5 flex items-center justify-between"><span
                        class="grid h-10 w-10 place-items-center rounded-2xl {{ $color }} text-white"><i
                            data-lucide="{{ $icon }}" class="h-5 w-5"></i></span><span
                        class="text-sm font-bold text-slate-500">{{ __($label) }}</span></div>
                <p class="text-4xl font-black">{{ $value }}</p>
                <p class="mt-2 text-xs font-semibold text-slate-400">{{ __('See all') }} →</p>
            </a>
        @endforeach
    </div>
    <div class="mt-4"><a href="{{ route('feeding-programs.index') }}"
            class="group flex items-center justify-between rounded-3xl bg-[#E8F5E9] p-5 ring-1 ring-[#A5D6A7] transition hover:-translate-y-0.5">
            <div>
                <p class="text-xs font-black uppercase tracking-wider text-[#1B5E20]">{{ __('Feeding Programs') }}</p>
                <p class="mt-1 text-sm text-[#1B5E20]/70">{{ $feedingProgramCount }} {{ __('active programs') }} ·
                    {{ $todayFeedingCount }} {{ __('tasks today') }}</p>
            </div><i data-lucide="arrow-up-right" class="h-5 w-5 text-[#1B5E20]"></i>
        </a></div>
    <div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-emerald-600">{{ __('Today') }}</p>
                    <h2 class="text-xl font-black">{{ __('Daily rhythm') }}</h2>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('feeding-programs.index') }}"
                        class="text-sm font-bold text-emerald-600">{{ __('Feeding Programs') }}</a>
                    <a href="{{ route('activities.create') }}"
                        class="text-sm font-bold text-emerald-600">{{ __('Activities') }} +</a>
                </div>
            </div>
            @forelse($todayActivities as $activity)
                <div class="flex items-center gap-4 border-t border-slate-100 py-4 dark:border-slate-800">
                    <div class="w-16 text-sm font-bold text-slate-400">{{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'g:i a' : 'g:i A') }}</div>
                    <div class="h-2 w-2 rounded-full bg-emerald-500"></div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold">{{ $activity->title }}</p>
                        <p class="text-xs text-slate-400">
                            {{ $activity->birds->pluck('name')->filter()->join(', ') ?: $activity->cages->pluck('name')->join(', ') ?: __('General') }}
                            · {{ __($activity->type) }}</p>
                    </div><span
                        class="rounded-full px-2 py-1 text-[10px] font-bold {{ $activity->status === 'Completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ __($activity->status) }}</span>
                </div>
            @empty
                @if ($todayFeedingOccurrences->isEmpty())
                    <p class="rounded-2xl bg-slate-50 p-8 text-center text-sm text-slate-500 dark:bg-slate-800">
                        {{ __('Nothing scheduled today. Enjoy the quiet.') }}</p>
                @endif
            @endforelse
            @foreach ($todayFeedingOccurrences as $occurrence)
                <div class="flex items-center gap-4 border-t border-slate-100 py-4 dark:border-slate-800">
                    <div class="w-16 text-sm font-bold text-slate-400">{{ __('All day') }}</div>
                    <div class="h-2 w-2 rounded-full bg-lime-500"></div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold">
                            {{ app()->isLocale('ar') && $occurrence->food?->name_ar
                                ? $occurrence->food->name_ar
                                : ($occurrence->food?->name ?? $occurrence->item?->food_name ?? __('Feeding')) }}</p>
                        <p class="text-xs text-slate-400">
                            {{ $occurrence->program->name }} ·
                            {{ $occurrence->birds->pluck('name')->filter()->join(', ') ?: $occurrence->cages->pluck('name')->join(', ') ?: __('General') }}
                        </p>
                    </div>
                    <span
                        class="rounded-full px-2 py-1 text-[10px] font-bold {{ $occurrence->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                        {{ __($occurrence->status === 'completed' ? 'Completed' : 'Pending') }}
                    </span>
                </div>
            @endforeach
        </section>
        <section class="rounded-3xl bg-[#1B5E20] p-6 text-white shadow-sm">
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-300">{{ __('Coming up') }}</p>
            <h2 class="mt-1 text-xl font-black">{{ __('Next activities') }}</h2>
            <div class="mt-5 space-y-4">
                @forelse($upcomingActivities as $activity)
                    <a href="{{ route('activities.edit', $activity) }}" class="block border-b border-white/10 pb-4">
                        <div class="flex justify-between gap-3">
                            <p class="font-bold">{{ $activity->title }}</p><span
                                class="text-xs text-emerald-300">{{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'j F' : 'M j') }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-400">{{ $activity->starts_at->translatedFormat(app()->isLocale('ar') ? 'g:i a' : 'g:i A') }} ·
                            {{ __($activity->type) }}</p>
                </a>@empty<p class="text-sm text-slate-400">{{ __('No pending activities yet.') }}</p>
                @endforelse
            </div>
        </section>
    </div>
    <section class="mt-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-emerald-600">{{ __('Breeding') }}</p>
                <h2 class="text-lg font-black">{{ __('Upcoming hatchings') }}</h2>
            </div>
            <a href="{{ route('eggs.index') }}" class="text-sm font-bold text-emerald-700">{{ __('Egg Management') }} →</a>
        </div>
        @forelse ($upcomingHatchings as $egg)
            <a href="{{ route('eggs.show', $egg) }}" class="grid gap-1 border-t border-slate-100 py-3 dark:border-slate-800 sm:grid-cols-[1fr_1fr_1.2fr_auto] sm:items-center">
                <span><b>{{ $egg->egg_number }}</b><small class="block text-slate-500">{{ __($egg->species) }}</small></span>
                <span class="text-sm text-slate-500">{{ $egg->cage->name }} · {{ $egg->fatherBird->name ?: __('Unnamed father') }} + {{ $egg->motherBird->name ?: __('Unnamed mother') }}</span>
                <span class="text-sm">{{ __('Estimated') }} {{ $egg->estimated_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F Y' : 'M j, Y') }}<small class="block text-slate-500">{{ $egg->minimum_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F' : 'M j') }} – {{ $egg->maximum_hatch_date->translatedFormat(app()->isLocale('ar') ? 'j F' : 'M j') }}</small></span>
                <span class="w-fit rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-700">{{ __('Incubating') }}</span>
            </a>
        @empty
            <p class="border-t border-slate-100 py-5 text-sm text-slate-500 dark:border-slate-800">{{ __('No incubating eggs have upcoming hatch dates.') }}</p>
        @endforelse
    </section>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
            <div class="mb-4 flex justify-between">
                <h2 class="text-lg font-black">{{ __('Recently added birds') }}</h2><a href="{{ route('birds.index') }}"
                    class="text-sm font-bold text-emerald-600">{{ __('See all') }}</a>
            </div>
            @forelse($recentBirds as $bird)
                <a href="{{ route('birds.show', $bird) }}"
                    data-modal-url="{{ route('birds.show', [$bird, 'modal' => 1]) }}"
                    data-modal-title="{{ $bird->name }}"
                    class="flex items-center gap-3 border-t border-slate-100 py-3 dark:border-slate-800"><span
                        class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-100 text-emerald-700">✦</span><span
                        class="flex-1"><b class="block">{{ $bird->name }}</b><small
                            class="text-slate-400">{{ __($bird->species) }} · #{{ $bird->ring_number }}</small></span><small
                            class="text-slate-400">{{ $bird->currentCage->first()?->name ?? __('Unassigned') }}</small></a>@empty<p
                            class="py-6 text-sm text-slate-500">{{ __('Add your first bird to get started.') }}</p>
            @endforelse
        </section>
        <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-slate-100 dark:bg-[#1B5E20] dark:ring-slate-800">
            <div class="mb-4 flex justify-between">
                <h2 class="text-lg font-black">{{ __('Recent notes') }}</h2><a href="{{ route('notes.create') }}"
                    class="text-sm font-bold text-emerald-600">{{ __('Write note') }}</a>
            </div>
            @forelse($recentNotes as $note)
                <div class="border-t border-slate-100 py-3 dark:border-slate-800">
                    <div class="flex justify-between"><b>{{ $note->title }}</b><small
                            class="text-slate-400">{{ $note->recorded_at->diffForHumans() }}</small></div>
                    <p class="mt-1 line-clamp-1 text-sm text-slate-500">{{ $note->description }}</p>
            </div>@empty<p class="py-6 text-sm text-slate-500">{{ __('Your activity history will appear here.') }}</p>
            @endforelse
        </section>
    </div>
@endsection
