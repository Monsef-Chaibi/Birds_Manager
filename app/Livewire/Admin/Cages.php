<?php

namespace App\Livewire\Admin;

use App\Models\Cage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Cages extends AdminComponent
{
    use WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->validate(['search' => ['nullable', 'string', 'max:100']]);
        $this->resetPage();
    }

    public function render(): View
    {
        $baseQuery = Cage::withoutGlobalScope('current_user');
        $cages = (clone $baseQuery)
            ->with(['user:id,name,email', 'currentBirds' => fn (BelongsToMany $query) => $query
                ->withoutGlobalScope('current_user')
                ->select('birds.id', 'birds.name', 'birds.ring_number', 'birds.species')])
            ->withCount([
                'currentBirds as occupant_count' => fn (Builder $query) => $query->withoutGlobalScope('current_user'),
                'breedingPairs as breeding_pairs_count' => fn (Builder $query) => $query->withoutGlobalScope('current_user'),
                'breedingPairs as active_breeding_pairs_count' => fn (Builder $query) => $query
                    ->withoutGlobalScope('current_user')
                    ->whereNull('ended_at'),
            ])
            ->when($this->search !== '', fn (Builder $query) => $query->where(function (Builder $query): void {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('location', 'like', '%'.$this->search.'%');
            }))
            ->orderBy('name')
            ->paginate(12);
        $totalCages = (clone $baseQuery)->count();
        $occupiedCages = (clone $baseQuery)
            ->whereHas('currentBirds', fn (Builder $query) => $query->withoutGlobalScope('current_user'))
            ->count();

        return view('livewire.admin.cages', [
            'cages' => $cages,
            'totalCages' => $totalCages,
            'occupiedCages' => $occupiedCages,
            'totalCapacity' => (int) (clone $baseQuery)->sum('capacity'),
        ]);
    }
}
