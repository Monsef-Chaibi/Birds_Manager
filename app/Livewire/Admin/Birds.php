<?php

namespace App\Livewire\Admin;

use App\Models\Bird;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Birds extends AdminComponent
{
    use WithPagination;

    public string $search = '';

    public string $species = '';

    public string $gender = '';

    public string $healthStatus = '';

    public string $mutation = '';

    public string $owner = '';

    protected function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'species' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:30'],
            'healthStatus' => ['nullable', 'string', 'max:80'],
            'mutation' => ['nullable', 'string', 'max:120'],
            'owner' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function updated(string $property): void
    {
        $this->validateOnly($property);
        $this->resetPage();
    }

    public function render(): View
    {
        $birds = Bird::withoutGlobalScope('current_user')
            ->with([
                'user:id,name,email',
                'currentCage' => fn (BelongsToMany $query) => $query->withoutGlobalScope('current_user'),
            ])
            ->withCount([
                'breedingPairsAsMale as male_breeding_pairs_count' => fn (Builder $query) => $query->withoutGlobalScope('current_user'),
                'breedingPairsAsFemale as female_breeding_pairs_count' => fn (Builder $query) => $query->withoutGlobalScope('current_user'),
            ])
            ->when($this->search !== '', fn (Builder $query) => $query->where(function (Builder $query): void {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('ring_number', 'like', '%'.$this->search.'%');
            }))
            ->when($this->species !== '', fn (Builder $query) => $query->where('species', $this->species))
            ->when($this->gender !== '', fn (Builder $query) => $query->where('gender', $this->gender))
            ->when($this->healthStatus !== '', fn (Builder $query) => $query->where('health_status', $this->healthStatus))
            ->when($this->mutation !== '', fn (Builder $query) => $query->where('color_mutations', 'like', '%'.$this->mutation.'%'))
            ->when($this->owner !== '', fn (Builder $query) => $query->whereHas('user', fn (Builder $userQuery) => $userQuery
                ->where('name', 'like', '%'.$this->owner.'%')
                ->orWhere('email', 'like', '%'.$this->owner.'%')))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.admin.birds', [
            'birds' => $birds,
            'speciesOptions' => Bird::withoutGlobalScope('current_user')->distinct()->orderBy('species')->pluck('species'),
            'genderOptions' => Bird::withoutGlobalScope('current_user')->whereNotNull('gender')->distinct()->orderBy('gender')->pluck('gender'),
            'statusOptions' => Bird::withoutGlobalScope('current_user')->distinct()->orderBy('health_status')->pluck('health_status'),
            'mutationOptions' => Bird::withoutGlobalScope('current_user')->whereNotNull('color_mutations')->distinct()->orderBy('color_mutations')->pluck('color_mutations'),
        ]);
    }
}
