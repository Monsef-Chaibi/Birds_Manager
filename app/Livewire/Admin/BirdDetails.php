<?php

namespace App\Livewire\Admin;

use App\Models\Bird;
use App\Models\Egg;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

#[Layout('layouts.admin')]
class BirdDetails extends AdminComponent
{
    #[Locked]
    public int $birdId;

    public function mount(int $bird): void
    {
        $this->birdId = $bird;
    }

    public function render(): View
    {
        $bird = Bird::withoutGlobalScope('current_user')
            ->with([
                'user:id,name,email',
                'currentCage' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
                'fatherBird' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
                'motherBird' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
                'fatheredBirds' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
                'motheredBirds' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
                'breedingPairsAsMale' => fn (Relation $query) => $query->withoutGlobalScope('current_user')->whereNull('ended_at'),
                'breedingPairsAsFemale' => fn (Relation $query) => $query->withoutGlobalScope('current_user')->whereNull('ended_at'),
            ])
            ->findOrFail($this->birdId);
        $eggs = Egg::withoutGlobalScope('current_user')
            ->where(fn (Builder $query) => $query
                ->where('father_bird_id', $bird->getKey())
                ->orWhere('mother_bird_id', $bird->getKey()))
            ->with(['cage' => fn (Relation $query) => $query->withoutGlobalScope('current_user')])
            ->latest('laying_date')
            ->limit(10)
            ->get();

        return view('livewire.admin.bird-details', ['bird' => $bird, 'eggs' => $eggs]);
    }
}
