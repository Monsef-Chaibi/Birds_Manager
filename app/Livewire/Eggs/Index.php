<?php

namespace App\Livewire\Eggs;

use App\Models\Cage;
use App\Models\Egg;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url(as: 'cage_id', except: '')]
    public string $cageId = '';

    #[Url(except: '')]
    public string $species = '';

    #[Url(except: '')]
    public string $status = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCageId(): void
    {
        $this->resetPage();
    }

    public function updatingSpecies(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->cageId = '';
        $this->species = '';
        $this->status = '';
        $this->resetPage();
    }

    public function deleteEgg(int $eggId): void
    {
        Egg::query()->findOrFail($eggId)->delete();
        $this->resetPage();
    }

    public function render(): View
    {
        $filters = Validator::make([
            'search' => $this->search,
            'cage_id' => $this->cageId !== '' ? $this->cageId : null,
            'species' => $this->species !== '' ? $this->species : null,
            'status' => $this->status !== '' ? $this->status : null,
        ], [
            'search' => ['nullable', 'string', 'max:120'],
            'cage_id' => ['nullable', 'integer', Rule::exists('cages', 'id')->where('user_id', Auth::id())],
            'species' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(Egg::STATUSES)],
        ])->validate();

        return view('livewire.eggs.index', [
            'eggs' => Egg::query()->withEggGroupCounts()->with(['cage', 'fatherBird', 'motherBird', 'hatchedBird'])
                ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                    $searchTerm = '%'.$search.'%';

                    $query->where(function (Builder $query) use ($searchTerm): void {
                        $query->where('egg_number', 'like', $searchTerm)
                            ->orWhere('species', 'like', $searchTerm)
                            ->orWhereHas('cage', fn (Builder $cageQuery) => $cageQuery->where('name', 'like', $searchTerm))
                            ->orWhereHas('fatherBird', fn (Builder $birdQuery) => $birdQuery->where('name', 'like', $searchTerm))
                            ->orWhereHas('motherBird', fn (Builder $birdQuery) => $birdQuery->where('name', 'like', $searchTerm));
                    });
                })
                ->when($filters['cage_id'] ?? null, fn (Builder $query, string $cageId) => $query->where('cage_id', $cageId))
                ->when($filters['species'] ?? null, fn (Builder $query, string $species) => $query->where('species', $species))
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->orderByDesc('laying_date')
                ->orderByDesc('id')
                ->paginate(15),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
            'speciesOptions' => Egg::query()->distinct()->orderBy('species')->pluck('species'),
            'statuses' => Egg::STATUSES,
        ]);
    }
}
