<?php

namespace App\Livewire\Activities;

use App\Models\Activity;
use App\Models\Bird;
use App\Models\Cage;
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
            'birdIds.*' => ['integer', 'distinct', 'exists:birds,id'],
            'cageIds' => ['array'],
            'cageIds.*' => ['integer', 'distinct', 'exists:cages,id'],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['nullable', 'date', 'after_or_equal:startsAt'],
        ]);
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

        abort_if($activity->isMultiDay(), 422, 'Complete each day separately on the calendar.');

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
        $this->reset(['editingId', 'title', 'birdIds', 'cageIds', 'startsAt', 'endsAt']);
        $this->resetValidation();
    }
}
