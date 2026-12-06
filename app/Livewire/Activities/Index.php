<?php

namespace App\Livewire\Activities;

use App\Models\Activity;
use App\Models\Bird;
use App\Models\Cage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'search')]
    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $typeFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public array $birdIds = [];

    public array $cageIds = [];

    public string $startsAt = '';

    public string $endsAt = '';

    public string $recurrenceType = 'none';

    public array $weekdays = [];

    public string $endsOn = '';

    public function openCreateModal(?string $startsAt = null): void
    {
        $this->resetForm();
        $this->startsAt = $startsAt ?: now()->roundMinute(15)->format('Y-m-d\TH:i');
        $this->showModal = true;
    }

    public function openEditModal(int $activityId): void
    {
        $activity = Activity::with(['birds', 'cages'])->findOrFail($activityId);
        $this->editingId = $activity->id;
        $this->title = $activity->title;
        $this->birdIds = $activity->birds->isNotEmpty()
            ? $activity->birds->pluck('id')->map(fn ($id) => (int) $id)->all()
            : ($activity->bird_id === null ? [] : [(int) $activity->bird_id]);
        $this->cageIds = $activity->cages->isNotEmpty()
            ? $activity->cages->pluck('id')->map(fn ($id) => (int) $id)->all()
            : ($activity->cage_id === null ? [] : [(int) $activity->cage_id]);
        $this->startsAt = $activity->starts_at->format('Y-m-d\TH:i');
        $this->endsAt = $activity->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->recurrenceType = $activity->recurrence_type ?? 'none';
        $this->weekdays = $activity->weekdays ?? [];
        $this->endsOn = $activity->ends_on?->format('Y-m-d') ?? '';
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function saveActivity(): void
    {
        $data = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'birdIds' => ['array'],
            'birdIds.*' => ['integer', 'distinct', Rule::exists('birds', 'id')->where('user_id', Auth::id())],
            'cageIds' => ['array'],
            'cageIds.*' => ['integer', 'distinct', Rule::exists('cages', 'id')->where('user_id', Auth::id())],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['nullable', 'date', 'after_or_equal:startsAt'],
            'recurrenceType' => ['required', 'in:none,weekly,monthly'],
            'weekdays' => ['array'],
            'weekdays.*' => ['integer', 'distinct', 'between:1,7'],
            'endsOn' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $data['weekdays'] = $data['recurrenceType'] === 'weekly'
            ? array_values(array_map('intval', $data['weekdays']))
            : [];
        $data['endsOn'] = $data['recurrenceType'] === 'none' ? '' : $data['endsOn'];

        $scheduleErrors = [];

        if ($data['recurrenceType'] !== 'none' && $data['endsOn'] === '') {
            $scheduleErrors['endsOn'] = __('Please select an end date for repeating activities.');
        }

        if ($data['recurrenceType'] === 'weekly' && $data['weekdays'] === []) {
            $scheduleErrors['weekdays'] = __('Select at least one weekday.');
        }

        if ($scheduleErrors !== []) {
            foreach ($scheduleErrors as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        }

        if ($data['recurrenceType'] !== 'none'
            && CarbonImmutable::parse($data['endsOn'])->startOfDay()->lt(CarbonImmutable::parse($data['startsAt'])->startOfDay())) {
            $this->addError('endsOn', __('The repeat end date must be on or after the start date.'));

            return;
        }

        if ($data['recurrenceType'] !== 'none'
            && $data['endsAt'] !== ''
            && CarbonImmutable::parse($data['startsAt'])->toDateString() !== CarbonImmutable::parse($data['endsAt'])->toDateString()) {
            $this->addError('endsAt', __('Repeating activities must be single-day.'));

            return;
        }

        $schedule = new Activity([
            'starts_at' => $data['startsAt'],
            'recurrence_type' => $data['recurrenceType'],
            'weekdays' => $data['weekdays'],
            'ends_on' => $data['endsOn'] ?: null,
        ]);

        if ($data['recurrenceType'] === 'weekly' && $schedule->occurrenceDatesBetween()->isEmpty()) {
            $this->addError('weekdays', __('Select a weekday that occurs before the repeat end date.'));

            return;
        }

        $birdIds = array_values(array_map('intval', $data['birdIds']));
        $cageIds = array_values(array_map('intval', $data['cageIds']));
        $activity = $this->editingId ? Activity::findOrFail($this->editingId) : new Activity([
            'type' => 'Other',
            'status' => 'Pending',
        ]);
        $activity->fill([
            'title' => $data['title'],
            'bird_id' => $birdIds[0] ?? null,
            'cage_id' => $cageIds[0] ?? null,
            'starts_at' => $data['startsAt'],
            'ends_at' => $data['endsAt'] ?: null,
            'recurrence_type' => $data['recurrenceType'],
            'weekdays' => $data['weekdays'],
            'ends_on' => $data['endsOn'] ?: null,
        ]);
        $activity->save();
        $activity->birds()->sync($birdIds);
        $activity->cages()->sync($cageIds);
        $activity->syncDailyStatuses();
        $this->closeModal();
        $this->resetPage();
        $this->dispatch('activity-saved');
    }

    public function markCompleted(int $activityId): void
    {
        $activity = Activity::findOrFail($activityId);

        abort_if($activity->usesDailyStatuses(), 422, 'Complete each day separately on the calendar.');

        $activity->update(['status' => 'Completed']);
    }

    public function deleteActivity(int $activityId): void
    {
        Activity::findOrFail($activityId)->delete();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->typeFilter = '';
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.activities.index', [
            'activities' => Activity::with(['birds', 'cages'])
                ->when($this->search, fn ($query) => $query->where('title', 'like', "%{$this->search}%"))
                ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
                ->when($this->typeFilter, fn ($query) => $query->where('type', $this->typeFilter))
                ->orderBy('starts_at')
                ->paginate(15),
            'birds' => Bird::orderBy('name')->get(),
            'cages' => Cage::with('currentBirds:id,name,ring_number,species,gender')->orderBy('name')->get(),
            'types' => Activity::query()->whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'title', 'birdIds', 'cageIds', 'startsAt', 'endsAt', 'recurrenceType', 'weekdays', 'endsOn']);
        $this->recurrenceType = 'none';
        $this->weekdays = [];
        $this->resetValidation();
    }
}
