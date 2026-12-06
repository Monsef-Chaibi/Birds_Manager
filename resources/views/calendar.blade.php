@extends('layouts.app', ['heading' => 'Calendar'])
@push('head')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales-all.global.min.js"></script>
@endpush
@section('content')
    <x-page-hero class="mb-4" eyebrow="Care calendar" title="See what is happening in your aviary"
        description="Click a date to schedule care, or drag an activity to reschedule it. Egg events show estimated hatch dates."
        icon="calendar-days">
        <a href="{{ route('activities.create') }}" data-modal-url="{{ route('activities.create', ['modal' => 1]) }}"
            data-modal-title="{{ __('Create activity') }}"
            class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#1B5E20] shadow-sm transition hover:bg-[#E8F5E9]">
            <i data-lucide="plus" class="h-4 w-4"></i>{{ __('Add activity') }}
        </a>
    </x-page-hero>
    <section class="mb-5 rounded-2xl border border-[#A5D6A7]/70 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div id="calendar-chips" class="flex flex-wrap gap-2"></div>
        <div class="mt-2 flex flex-wrap gap-3 text-xs font-semibold text-slate-600 dark:text-slate-300">
            <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full bg-blue-600"></i>{{ __('Incubating') }}</span>
            <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full bg-amber-500"></i>{{ __('Approaching hatch') }}</span>
            <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full bg-green-600"></i>{{ __('Hatched') }}</span>
            <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full bg-violet-600"></i>{{ __('Infertile') }}</span>
            <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full bg-red-600"></i>{{ __('Failed') }}</span>
            <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full bg-yellow-400"></i>{{ __('Pending activity') }}</span>
            <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full bg-red-600"></i>{{ __('Overdue activity') }}</span>
            <span class="inline-flex items-center gap-1"><i class="h-2.5 w-2.5 rounded-full bg-green-600"></i>{{ __('Completed activity') }}</span>
        </div>
    </section>
    <div x-data="{ open: false }" class="relative mb-5 flex justify-end">
        <button type="button" @click="open = !open"
            class="bm-button-outline inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold"><i
                data-lucide="filter" class="h-4 w-4"></i> {{ __('Calendar filters') }} <span id="calendar-filter-count"
                class="hidden grid h-5 min-w-5 place-items-center rounded-full bg-[#66BB6A] px-1 text-[10px] text-white">0</span></button>
        <div x-cloak x-show="open" x-transition.origin.top.end @click.outside="open = false"
            class="bm-filter-panel absolute end-0 top-12 z-30 w-full max-w-2xl rounded-2xl bg-white p-4 dark:bg-[#1B5E20]">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"><select id="calendar-type"
                    class="bm-control rounded-xl px-3 py-2.5 text-sm">
                    <option value="">{{ __('All activity types') }}</option>
                    @foreach ($types as $type)
                        <option>{{ __($type) }}</option>
                    @endforeach
                </select>
                <div class="sm:col-span-2"><x-record-picker :items="$birds" kind="bird" label="Bird"
                        id="calendar-bird-picker" target-id="calendar-bird" :selected="request('bird_id')"
                        empty-label="All birds" placeholder="Search birds..." /></div>
                <div class="sm:col-span-2"><x-record-picker :items="$cages" kind="cage" label="Cage"
                        id="calendar-cage-picker" target-id="calendar-cage" :selected="request('cage_id')"
                        empty-label="All cages" placeholder="Search cages..." /></div>
                <select id="calendar-status" class="bm-control rounded-xl px-3 py-2.5 text-sm">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach (['Pending', 'Completed', 'Cancelled'] as $status)
                        <option>{{ __($status) }}</option>
                    @endforeach
                </select><input id="calendar-date-from" type="date" aria-label="{{ __('From date') }}"
                    class="bm-control rounded-xl px-3 py-2.5 text-sm"><input id="calendar-date-to" type="date"
                    aria-label="{{ __('To date') }}" class="bm-control rounded-xl px-3 py-2.5 text-sm">
            </div>
            <div class="mt-4 flex justify-end gap-2 border-t border-[#A5D6A7]/50 pt-3"><button type="button"
                    id="calendar-filter-reset"
                    class="rounded-xl bg-[#E8F5E9] px-3 py-2 text-xs font-bold text-[#1B5E20]">{{ __('Reset all') }}</button><button
                    type="button" @click="open = false"
                    class="bm-button-primary rounded-xl px-3 py-2 text-xs font-bold">{{ __('Apply filters') }}</button></div>
        </div>
    </div>
    <div class="bm-calendar rounded-3xl bg-white p-4 shadow-sm ring-1 ring-[#A5D6A7]/60 dark:bg-[#1B5E20] md:p-6">
        <div id="calendar"></div>
    </div>
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const getModal = () => document.querySelector('[x-data="modalManager()"]')?._x_dataStack?.[0];
                const localDateTime = date => {
                    const pad = value => String(value).padStart(2, '0');

                    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
                };
                const filterMap = [
                    ['type', 'calendar-type'],
                    ['bird_id', 'calendar-bird'],
                    ['cage_id', 'calendar-cage'],
                    ['status', 'calendar-status'],
                    ['date_from', 'calendar-date-from'],
                    ['date_to', 'calendar-date-to']
                ];
                const params = () => new URLSearchParams(Object.fromEntries(filterMap.map(([key, id]) => [key, document
                    .getElementById(id).value
                ]).filter(([, value]) => value)));
                const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
                    initialView: 'dayGridMonth',
                    height: 'auto',
                    selectable: true,
                    editable: true,
                    nowIndicator: true,
                    dayMaxEvents: 3,
                    direction: document.documentElement.dir,
                    locale: @js(app()->getLocale()),
                    events: (info, success, failure) => {
                        const activityParams = params();
                        activityParams.set('start', info.startStr);
                        activityParams.set('end', info.endStr);

                        Promise.all([
                            fetch(`{{ route('calendar.events') }}?${activityParams}`).then(response => response
                                .json()),
                            fetch(
                                `{{ route('feeding.events') }}?start=${encodeURIComponent(info.startStr)}&end=${encodeURIComponent(info.endStr)}`
                            ).then(response => response.json()),
                        ]).then(([activities, feeding]) => success([...activities, ...feeding])).catch(failure);
                    },
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    dateClick: info => getModal()?.show(
                        `{{ route('activities.create') }}?modal=1&starts_at=${encodeURIComponent(localDateTime(info.date))}`,
                        @js(__('Create activity'))),
                    select: info => {
                        const end = new Date(info.end);
                        if (info.allDay) {
                            end.setDate(end.getDate() - 1);
                            end.setHours(23, 59, 0, 0);
                        }
                        const query = new URLSearchParams({
                            modal: '1',
                            starts_at: localDateTime(info.start),
                            ends_at: localDateTime(end),
                        });
                        getModal()?.show(`{{ route('activities.create') }}?${query}`, @js(__('Create activity')));
                        calendar.unselect();
                    },
                    eventClick: info => {
                        const props = info.event.extendedProps;
                        if (props.egg) {
                            getModal()?.show(
                                `{{ url('/eggs') }}/${props.eggId}/details`,
                                @js(__('Egg details')));
                        } else if (props.feeding) {
                            getModal()?.show(
                                `{{ url('/feeding/occurrences') }}/${info.event.id.replace('feeding-', '')}/details`,
                                @js(__('Feeding details')));
                        } else {
                            const activityId = props.activityId || info.event.id;
                            const activityDate = props.activityDate ?
                                `?activity_date=${encodeURIComponent(props.activityDate)}` : '';
                            getModal()?.show(
                                `{{ url('/activities') }}/${activityId}/details${activityDate}`,
                                @js(__('Activity details')));
                        }
                    },
                    eventDrop: info => syncEvent(info),
                    eventResize: info => syncEvent(info)
                });

                function syncEvent(info) {
                    const feeding = info.event.extendedProps.feeding;
                    if (info.event.extendedProps.egg) {
                        info.revert();
                        return;
                    }
                    const url = feeding ?
                        `{{ url('/feeding/occurrences') }}/${info.event.id.replace('feeding-', '')}/reschedule` :
                        `{{ url('/activities') }}/${info.event.id}/reschedule`;
                    const body = feeding ? {
                        starts_at: info.event.start.toISOString()
                    } : {
                        starts_at: info.event.start.toISOString(),
                        ends_at: info.event.end?.toISOString()
                    };
                    fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(body)
                    }).then(response => {
                        if (!response.ok) throw new Error();
                    }).catch(() => {
                        info.revert();
                    });
                }
                const filters = [...document.querySelectorAll(
                    '#calendar-type,#calendar-bird,#calendar-cage,#calendar-status,#calendar-date-from,#calendar-date-to'
                )];
                const updateFilterUi = () => {
                    const active = filters.filter(filter => filter.value);
                    const count = document.getElementById('calendar-filter-count');
                    count.textContent = active.length;
                    count.classList.toggle('hidden', active.length === 0);
                    document.getElementById('calendar-chips').innerHTML = active.map(filter =>
                        `<span class="bm-chip inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-bold">${filter.selectedOptions[0].text}<button type="button" class="bm-compact-control" data-filter="${filter.id}" aria-label="${@js(__('Remove filter'))}">×</button></span>`
                    ).join('');
                    document.querySelectorAll('[data-filter]').forEach(button => button.addEventListener('click',
                        () => {
                            const filter = document.getElementById(button.dataset.filter);
                            filter.value = '';
                            filter.dispatchEvent(new Event('record-picker-sync'));
                            updateFilterUi();
                            calendar.refetchEvents();
                        }));
                };
                filters.forEach(filter => filter.addEventListener('change', () => {
                    updateFilterUi();
                    calendar.refetchEvents();
                }));
                document.getElementById('calendar-filter-reset').addEventListener('click', () => {
                    filters.forEach(filter => {
                        filter.value = '';
                        filter.dispatchEvent(new Event('record-picker-sync'));
                    });
                    updateFilterUi();
                    calendar.refetchEvents();
                });
                window.addEventListener('bird-manager:changed', () => calendar.refetchEvents());
                calendar.render();
                updateFilterUi();
            });
        </script>
    @endpush
@endsection
