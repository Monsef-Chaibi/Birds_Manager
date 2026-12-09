<?php

namespace App\Livewire\Admin;

use App\Models\BreedingPair;
use App\Models\Egg;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Breeding extends AdminComponent
{
    use WithPagination;

    public string $pairStatus = 'all';

    public string $eggStatus = 'all';

    protected function rules(): array
    {
        return [
            'pairStatus' => ['required', Rule::in(['all', 'active', 'ended'])],
            'eggStatus' => ['required', Rule::in(array_merge(['all'], Egg::STATUSES))],
        ];
    }

    public function updatedPairStatus(): void
    {
        $this->validateOnly('pairStatus');
        $this->resetPage(pageName: 'pairsPage');
    }

    public function updatedEggStatus(): void
    {
        $this->validateOnly('eggStatus');
        $this->resetPage(pageName: 'eggsPage');
    }

    public function render(): View
    {
        $pairs = BreedingPair::withoutGlobalScope('current_user')
            ->with([
                'cage' => fn (Relation $query) => $query
                    ->withoutGlobalScope('current_user')
                    ->with('user:id,name,email')
                    ->withCount(['eggs' => fn (Builder $eggQuery) => $eggQuery->withoutGlobalScope('current_user')]),
                'maleBird' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
                'femaleBird' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
            ])
            ->when($this->pairStatus === 'active', fn (Builder $query) => $query->whereNull('ended_at'))
            ->when($this->pairStatus === 'ended', fn (Builder $query) => $query->whereNotNull('ended_at'))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate(10, pageName: 'pairsPage');

        $eggs = Egg::withoutGlobalScope('current_user')
            ->with([
                'cage' => fn (Relation $query) => $query->withoutGlobalScope('current_user')->with('user:id,name,email'),
                'fatherBird' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
                'motherBird' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
                'hatchedBird' => fn (Relation $query) => $query->withoutGlobalScope('current_user'),
            ])
            ->when($this->eggStatus !== 'all', fn (Builder $query) => $query->where('status', $this->eggStatus))
            ->orderByDesc('laying_date')
            ->orderByDesc('id')
            ->paginate(10, pageName: 'eggsPage');

        return view('livewire.admin.breeding', [
            'pairs' => $pairs,
            'eggs' => $eggs,
            'pairCount' => BreedingPair::withoutGlobalScope('current_user')->count(),
            'activePairCount' => BreedingPair::withoutGlobalScope('current_user')->whereNull('ended_at')->count(),
            'eggCount' => Egg::withoutGlobalScope('current_user')->count(),
            'hatchedCount' => Egg::withoutGlobalScope('current_user')->where('status', 'Hatched')->count(),
            'eggStatuses' => Egg::query()->withoutGlobalScope('current_user')->distinct()->orderBy('status')->pluck('status'),
        ]);
    }
}
