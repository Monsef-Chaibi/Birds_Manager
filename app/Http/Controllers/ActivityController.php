<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Bird;
use App\Models\Cage;
use App\Models\Egg;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $activities = Activity::with(['bird', 'cage'])->when($request->search, fn ($q, $s) => $q->where('title', 'like', "%$s%"))->when($request->status, fn ($q, $v) => $q->where('status', $v))->when($request->type, fn ($q, $v) => $q->where('type', $v))->orderBy('starts_at')->paginate(15)->withQueryString();

        return view('activities.index', ['activities' => $activities, 'types' => Activity::distinct()->orderBy('type')->pluck('type')]);
    }

    public function create(Request $request)
    {
        $birdId = $request->integer('bird_id') ?: null;
        $cageId = $request->integer('cage_id') ?: null;
        $lockRelationships = $request->boolean('lock_relationships');
        $lockBirds = $lockRelationships && $request->boolean('lock_bird');
        $lockCages = $lockRelationships && $request->boolean('lock_cage');

        if ($request->boolean('modal')) {
            $contextBirdIds = $this->contextIds($request->input('bird_ids'), $birdId);
            $contextCageIds = $this->contextIds($request->input('cage_ids'), $cageId);
            $startsAt = $request->date('starts_at') ?? now()->roundMinute(15);
            $endsAt = $request->date('ends_at');

            return view('activities._form', [
                'activity' => new Activity([
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'bird_id' => $contextBirdIds[0] ?? $birdId,
                    'cage_id' => $contextCageIds[0] ?? $cageId,
                ]),
                'birds' => Bird::orderBy('name')->get(),
                'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
                'selectedBirdIds' => $lockBirds ? $contextBirdIds : old('bird_ids', $birdId ? [$birdId] : []),
                'selectedCageIds' => $lockCages ? $contextCageIds : old('cage_ids', $cageId ? [$cageId] : []),
                'lockBirds' => $lockBirds,
                'lockCages' => $lockCages,
                'lockRelationships' => $lockRelationships,
                'lockedBirdIds' => $lockBirds ? $contextBirdIds : [],
                'lockedCageIds' => $lockCages ? $contextCageIds : [],
            ]);
        }

        return view('activities.form', [
            'activity' => new Activity([
                'starts_at' => now()->roundMinute(15),
                'bird_id' => $birdId,
                'cage_id' => $cageId,
            ]),
            'birds' => Bird::orderBy('name')->get(),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->boolean('lock_relationships')) {
            $lockedRelationships = [];

            if ($request->boolean('lock_bird')) {
                $lockedRelationships['bird_ids'] = $this->contextIds($request->query('bird_ids'));
            }

            if ($request->boolean('lock_cage')) {
                $lockedRelationships['cage_ids'] = $this->contextIds($request->query('cage_ids'));
            }

            $request->merge($lockedRelationships);
        }

        $data = $this->validated($request);
        $activity = Activity::create($data + ['type' => 'Other', 'status' => 'Pending']);
        $activity->syncDailyStatuses();
        $this->syncRelationships($activity, $data);

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Activity scheduled.'), 'activity' => $activity]);
        }

        return redirect()->route('activities.index')->with('success', __('Activity scheduled.'));
    }

    public function edit(Request $request, Activity $activity)
    {
        if ($request->boolean('modal')) {
            $activity->load(['birds', 'cages']);

            return view('activities._form', [
                'activity' => $activity,
                'birds' => Bird::orderBy('name')->get(),
                'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
                'selectedBirdIds' => old('bird_ids', $activity->birds->pluck('id')->all()),
                'selectedCageIds' => old('cage_ids', $activity->cages->pluck('id')->all()),
                'lockBirds' => false,
                'lockCages' => false,
                'lockRelationships' => false,
                'lockedBirdIds' => [],
                'lockedCageIds' => [],
            ]);
        }

        return view('activities.form', ['activity' => $activity, 'birds' => Bird::orderBy('name')->get(), 'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get()]);
    }

    public function update(Request $request, Activity $activity)
    {
        $data = $this->validated($request);
        $activity->update($data);
        $activity->syncDailyStatuses();
        $this->syncRelationships($activity, $data);

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Activity updated.'), 'activity' => $activity]);
        }

        return redirect()->route('activities.index')->with('success', __('Activity updated.'));
    }

    public function destroy(Request $request, Activity $activity)
    {
        $activity->delete();

        return $request->expectsJson() ? response()->json(['message' => __('Activity deleted.')]) : back()->with('success', __('Activity deleted.'));
    }

    public function complete(Request $request, Activity $activity)
    {
        $data = $request->validate([
            'activity_date' => [Rule::requiredIf($activity->usesDailyStatuses()), 'nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(['Pending', 'Completed'])],
        ]);

        if ($activity->usesDailyStatuses()) {
            $activity->setDailyStatus($data['activity_date'], $data['status'] ?? 'Completed');
            $message = __('Activity day status updated.');
        } else {
            $activity->update(['status' => $data['status'] ?? 'Completed']);
            $message = __('Activity marked completed.');
        }

        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('success', $message);
    }

    public function calendar()
    {
        return view('calendar', [
            'birds' => Bird::orderBy('name')->get(),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
            'types' => Activity::distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    public function details(Request $request, Activity $activity)
    {
        $activity->load(['birds', 'cages']);
        $data = $request->validate(['activity_date' => ['nullable', 'date_format:Y-m-d']]);
        $activityDate = $data['activity_date'] ?? null;
        $dayStatus = $activityDate
            ? $activity->dailyStatuses()->whereDate('activity_date', $activityDate)->firstOrFail()
            : null;
        $occurrenceStartsAt = $activity->starts_at;
        $occurrenceEndsAt = $activity->ends_at;

        if ($activityDate && $activity->isRecurring()) {
            $occurrenceStartsAt = CarbonImmutable::parse($activityDate.' '.$activity->starts_at->format('H:i:s'));
            $occurrenceEndsAt = $activity->ends_at
                ? CarbonImmutable::parse($activityDate.' '.$activity->ends_at->format('H:i:s'))
                : null;
        }

        return view('activities._details', compact('activity', 'activityDate', 'dayStatus', 'occurrenceStartsAt', 'occurrenceEndsAt'));
    }

    public function events(Request $request)
    {
        $filters = $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);
        $rangeStart = isset($filters['start']) ? CarbonImmutable::parse($filters['start'])->startOfDay() : null;
        $rangeEnd = isset($filters['end']) ? CarbonImmutable::parse($filters['end'])->subMicrosecond()->startOfDay() : null;

        if (isset($filters['date_from'])) {
            $dateFrom = CarbonImmutable::parse($filters['date_from'])->startOfDay();
            $rangeStart = $rangeStart === null ? $dateFrom : $rangeStart->max($dateFrom);
        }

        if (isset($filters['date_to'])) {
            $dateTo = CarbonImmutable::parse($filters['date_to'])->startOfDay();
            $rangeEnd = $rangeEnd === null ? $dateTo : $rangeEnd->min($dateTo);
        }

        $activities = Activity::with(['birds', 'cages'])
            ->with('dailyStatuses')
            ->when($request->type, fn ($query, $type) => $query->where('type', $type))
            ->when($request->bird_id, fn ($query, $birdId) => $query->whereHas('birds', fn ($birds) => $birds->whereKey($birdId)))
            ->when($request->cage_id, fn ($query, $cageId) => $query->whereHas('cages', fn ($cages) => $cages->whereKey($cageId)))
            ->when($request->date_from, fn ($query, $date) => $query->where(fn ($activities) => $activities
                ->whereDate('ends_at', '>=', $date)
                ->orWhere(fn ($activities) => $activities->whereNull('ends_at')->whereDate('starts_at', '>=', $date))
                ->orWhere(fn ($activities) => $activities->whereIn('recurrence_type', ['weekly', 'monthly'])->whereDate('ends_on', '>=', $date))))
            ->when($request->date_to, fn ($query, $date) => $query->whereDate('starts_at', '<=', $date))
            ->get()
            ->flatMap(fn (Activity $activity) => $this->eventsForActivity($activity, $rangeStart, $rangeEnd))
            ->when($request->status, fn (Collection $events, string $status) => $events
                ->filter(fn (array $event): bool => $event['extendedProps']['status'] === $status))
            ->values();

        $eggs = Egg::with(['cage', 'fatherBird', 'motherBird'])
            ->when($request->bird_id, fn ($query, $birdId) => $query->where(fn ($eggs) => $eggs
                ->where('father_bird_id', $birdId)
                ->orWhere('mother_bird_id', $birdId)))
            ->when($request->cage_id, fn ($query, $cageId) => $query->where('cage_id', $cageId))
            ->when($request->date_from, fn ($query, $date) => $query->whereDate('maximum_hatch_date', '>=', $date))
            ->when($request->date_to, fn ($query, $date) => $query->whereDate('minimum_hatch_date', '<=', $date))
            ->get()
            ->map(fn (Egg $egg) => [
                'id' => 'egg-'.$egg->id,
                'title' => __('Hatching').' · '.$egg->egg_number,
                'start' => $egg->estimated_hatch_date->toDateString(),
                'backgroundColor' => $egg->calendarColor(),
                'borderColor' => $egg->calendarColor(),
                'editable' => false,
                'startEditable' => false,
                'durationEditable' => false,
                'extendedProps' => [
                    'egg' => true,
                    'eggId' => $egg->id,
                    'status' => $egg->status,
                    'species' => $egg->species,
                    'cage' => $egg->cage->name,
                    'father' => $egg->fatherBird->name ?: 'Unnamed bird',
                    'mother' => $egg->motherBird->name ?: 'Unnamed bird',
                    'earliestHatchDate' => $egg->minimum_hatch_date->toDateString(),
                    'estimatedHatchDate' => $egg->estimated_hatch_date->toDateString(),
                    'latestHatchDate' => $egg->maximum_hatch_date->toDateString(),
                ],
            ]);

        return $activities->concat($eggs)->values();
    }

    public function reschedule(Request $request, Activity $activity)
    {
        $data = $request->validate(['starts_at' => ['required', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at']]);
        $activity->update($data);

        return response()->json(['message' => __('Activity time updated.')]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'recurrence_type' => ['nullable', Rule::in(['none', 'weekly', 'monthly'])],
            'weekdays' => ['nullable', 'array'],
            'weekdays.*' => ['integer', 'distinct', 'between:1,7'],
            'ends_on' => ['nullable', 'date_format:Y-m-d'],
            'bird_ids' => ['nullable', 'array'],
            'bird_ids.*' => ['integer', 'distinct', Rule::exists('birds', 'id')->where('user_id', Auth::id())],
            'cage_ids' => ['nullable', 'array'],
            'cage_ids.*' => ['integer', 'distinct', Rule::exists('cages', 'id')->where('user_id', Auth::id())],
            'bird_id' => ['nullable', Rule::exists('birds', 'id')->where('user_id', Auth::id())],
            'cage_id' => ['nullable', Rule::exists('cages', 'id')->where('user_id', Auth::id())],
        ]);
        $data['recurrence_type'] ??= 'none';
        $data['weekdays'] = $data['recurrence_type'] === 'weekly'
            ? array_values(array_map('intval', $data['weekdays'] ?? []))
            : [];
        $data['ends_on'] = $data['recurrence_type'] === 'none' ? null : ($data['ends_on'] ?? null);

        $scheduleErrors = [];

        if ($data['recurrence_type'] !== 'none' && $data['ends_on'] === null) {
            $scheduleErrors['ends_on'] =
                __('Please select an end date for repeating activities.');
        }

        if ($data['recurrence_type'] === 'weekly' && $data['weekdays'] === []) {
            $scheduleErrors['weekdays'] = __('Select at least one weekday.');
        }

        if ($scheduleErrors !== []) {
            throw ValidationException::withMessages($scheduleErrors);
        }

        if ($data['recurrence_type'] !== 'none'
            && CarbonImmutable::parse($data['ends_on'])->startOfDay()->lt(CarbonImmutable::parse($data['starts_at'])->startOfDay())) {
            throw ValidationException::withMessages([
                'ends_on' => __('The repeat end date must be on or after the start date.'),
            ]);
        }

        if ($data['recurrence_type'] !== 'none' && isset($data['ends_at'])
            && CarbonImmutable::parse($data['starts_at'])->toDateString() !== CarbonImmutable::parse($data['ends_at'])->toDateString()) {
            throw ValidationException::withMessages([
                'ends_at' => __('Repeating activities must be single-day.'),
            ]);
        }

        $schedule = new Activity([
            'starts_at' => $data['starts_at'],
            'recurrence_type' => $data['recurrence_type'],
            'weekdays' => $data['weekdays'],
            'ends_on' => $data['ends_on'],
        ]);

        if ($data['recurrence_type'] === 'weekly' && $schedule->occurrenceDatesBetween()->isEmpty()) {
            throw ValidationException::withMessages([
                'weekdays' => __('Select a weekday that occurs before the repeat end date.'),
            ]);
        }

        return $data;
    }

    /**
     * @return array<int, int>
     */
    private function contextIds(mixed $ids, ?int $fallbackId = null): array
    {
        if ($ids === null || $ids === '') {
            return $fallbackId === null ? [] : [$fallbackId];
        }

        return collect(is_array($ids) ? $ids : [$ids])
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    private function syncRelationships(Activity $activity, array $data): void
    {
        $birdIds = $data['bird_ids'] ?? (isset($data['bird_id']) ? [$data['bird_id']] : []);
        $cageIds = $data['cage_ids'] ?? (isset($data['cage_id']) ? [$data['cage_id']] : []);
        $activity->birds()->sync($birdIds);
        $activity->cages()->sync($cageIds);
        $activity->update([
            'bird_id' => $birdIds[0] ?? null,
            'cage_id' => $cageIds[0] ?? null,
        ]);
    }

    private function colorFor(Activity $activity): string
    {
        if ($activity->status === 'Completed') {
            return '#16a34a';
        }

        if ($activity->status !== 'Completed' && $activity->starts_at->isPast()) {
            return '#dc2626';
        }

        return '#facc15';
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function eventsForActivity(
        Activity $activity,
        ?CarbonImmutable $rangeStart = null,
        ?CarbonImmutable $rangeEnd = null,
    ): Collection {
        if ($activity->isRecurring()) {
            return $activity->occurrenceDatesBetween($rangeStart, $rangeEnd)
                ->map(function (string $date) use ($activity): array {
                    $startsAt = CarbonImmutable::parse($date.' '.$activity->starts_at->format('H:i:s'));
                    $endsAt = $activity->ends_at
                        ? CarbonImmutable::parse($date.' '.$activity->ends_at->format('H:i:s'))
                        : null;
                    $dayStatus = $activity->dailyStatuses->first(
                        fn ($status): bool => $status->activity_date->toDateString() === $date,
                    );
                    $status = $dayStatus?->status ?? 'Pending';
                    $color = $this->colorForOccurrence($status, $startsAt);

                    return [
                        'id' => "activity-{$activity->id}-{$date}",
                        'title' => $activity->title,
                        'start' => $startsAt->toIso8601String(),
                        'end' => $endsAt?->toIso8601String(),
                        'backgroundColor' => $color,
                        'borderColor' => $color,
                        'editable' => false,
                        'startEditable' => false,
                        'durationEditable' => false,
                        'extendedProps' => [
                            'activityId' => $activity->id,
                            'activityDate' => $date,
                            'status' => $status,
                            'type' => $activity->type,
                            'description' => $activity->description,
                            'birds' => $activity->birds->pluck('name')->filter()->values(),
                            'cages' => $activity->cages->pluck('name')->values(),
                        ],
                    ];
                });
        }

        if (! $activity->isMultiDay()) {
            return collect([[
                'id' => $activity->id,
                'title' => $activity->title,
                'start' => $activity->starts_at->toIso8601String(),
                'end' => $activity->ends_at?->toIso8601String(),
                'backgroundColor' => $this->colorFor($activity),
                'borderColor' => $this->colorFor($activity),
                'extendedProps' => [
                    'activityId' => $activity->id,
                    'status' => $activity->status,
                    'type' => $activity->type,
                    'description' => $activity->description,
                    'birds' => $activity->birds->pluck('name')->filter()->values(),
                    'cages' => $activity->cages->pluck('name')->values(),
                ],
            ]]);
        }

        return $activity->dailyStatuses->map(function ($dayStatus) use ($activity): array {
            $date = $dayStatus->activity_date->toDateString();
            $color = $this->colorForDailyStatus($dayStatus->status, $date);

            return [
                'id' => "activity-{$activity->id}-{$date}",
                'title' => $activity->title,
                'start' => $date,
                'end' => CarbonImmutable::parse($date)->addDay()->toDateString(),
                'allDay' => true,
                'backgroundColor' => $color,
                'borderColor' => $color,
                'editable' => false,
                'startEditable' => false,
                'durationEditable' => false,
                'extendedProps' => [
                    'activityId' => $activity->id,
                    'activityDate' => $date,
                    'status' => $dayStatus->status,
                    'type' => $activity->type,
                    'description' => $activity->description,
                    'birds' => $activity->birds->pluck('name')->filter()->values(),
                    'cages' => $activity->cages->pluck('name')->values(),
                ],
            ];
        });
    }

    private function colorForDailyStatus(string $status, string $date): string
    {
        if ($status === 'Completed') {
            return '#16a34a';
        }

        if ($status === 'Cancelled') {
            return '#64748b';
        }

        return CarbonImmutable::parse($date)->endOfDay()->isBefore(now()) ? '#dc2626' : '#facc15';
    }

    private function colorForOccurrence(string $status, CarbonImmutable $startsAt): string
    {
        if ($status === 'Completed') {
            return '#16a34a';
        }

        if ($status === 'Cancelled') {
            return '#64748b';
        }

        return $startsAt->isPast() ? '#dc2626' : '#facc15';
    }
}
