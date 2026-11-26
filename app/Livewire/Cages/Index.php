<?php

namespace App\Livewire\Cages;

use App\Models\Bird;
use App\Models\Cage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public array $selectedBirdIds = [];

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $cageId): void
    {
        $cage = Cage::with('currentBirds')->findOrFail($cageId);
        $this->editingId = $cage->id;
        $this->name = $cage->name;
        $this->selectedBirdIds = $cage->currentBirds->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function saveCage(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('cages', 'name')->ignore($this->editingId)],
            'selectedBirdIds' => ['array', 'max:10'],
            'selectedBirdIds.*' => ['integer', 'distinct', 'exists:birds,id'],
        ]);

        DB::transaction(function () use ($data) {
            $cage = $this->editingId ? Cage::findOrFail($this->editingId) : Cage::create([
                'name' => $data['name'],
                'capacity' => 10,
            ]);
            if ($this->editingId) {
                $cage->update(['name' => $data['name']]);
            }
            $this->syncBirds($cage, $data['selectedBirdIds']);
        });

        $this->closeModal();
        $this->resetPage();
        $this->dispatch('cage-saved');
    }

    public function deleteCage(int $cageId): void
    {
        $cage = Cage::findOrFail($cageId);
        if ($cage->currentBirds()->exists()) {
            $this->addError('delete', 'Move assigned birds before deleting this cage.');

            return;
        }
        $cage->delete();
        $this->dispatch('cage-saved');
    }

    public function render()
    {
        return view('livewire.cages.index', [
            'cages' => Cage::withCount('currentBirds')
                ->with(['currentBirds' => fn ($birds) => $birds->orderBy('name')])
                ->when($this->search, fn ($query) => $query->where('name', 'like', "%{$this->search}%"))
                ->latest()
                ->paginate(12),
            'birds' => Bird::with('currentCage')->orderBy('name')->get(),
        ]);
    }

    private function syncBirds(Cage $cage, array $birdIds): void
    {
        $birdIds = array_values(array_unique(array_map('intval', $birdIds)));
        $currentIds = $cage->currentBirds()->pluck('birds.id')->all();
        $removeIds = array_diff($currentIds, $birdIds);
        if ($removeIds) {
            DB::table('cage_bird')->where('cage_id', $cage->id)->whereIn('bird_id', $removeIds)->whereNull('removed_at')->update(['removed_at' => now(), 'updated_at' => now()]);
        }
        foreach (array_diff($birdIds, $currentIds) as $birdId) {
            $otherCage = Bird::findOrFail($birdId)->currentCage()->first();
            if ($otherCage && ! $otherCage->is($cage)) {
                throw ValidationException::withMessages([
                    'selectedBirdIds' => __('Bird :bird is already assigned to :cage.', [
                        'bird' => $birdId,
                        'cage' => $otherCage->name,
                    ]),
                ]);
            }
            $cage->birds()->attach($birdId, ['assigned_at' => now()]);
        }
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'selectedBirdIds']);
        $this->resetValidation();
    }
}
