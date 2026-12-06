<?php

namespace App\Livewire\Birds;

use App\Models\Bird;
use App\Models\Cage;
use App\Models\IncubationSetting;
use Illuminate\Support\Facades\Auth;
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

    #[Url]
    public string $speciesFilter = '';

    #[Url]
    public string $cageFilter = '';

    public bool $showCreateModal = false;

    public string $name = '';

    public string $ringNumber = '';

    public string $species = 'Canary';

    public string $colorMutation = 'Normal';

    public string $gender = 'Unknown';

    public ?int $fatherBirdId = null;

    public ?int $motherBirdId = null;

    public string $dateOfBirth = '';

    public string $purchaseDate = '';

    public string $healthStatus = 'Healthy';

    public string $description = '';

    public function updatedSpecies(): void
    {
        $this->colorMutation = $this->mutations()[$this->species][0];
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetValidation();
    }

    public function saveBird(): void
    {
        $data = $this->validate();
        if (! in_array($data['colorMutation'], $this->mutations()[$data['species']], true)) {
            throw ValidationException::withMessages(['colorMutation' => __('Choose a mutation for the selected species.')]);
        }

        Bird::create([
            'name' => $data['name'] ?: null,
            'ring_number' => $data['ringNumber'] ?: null,
            'species' => $data['species'],
            'color_mutations' => $data['colorMutation'],
            'gender' => $data['gender'],
            'father_bird_id' => $data['fatherBirdId'],
            'mother_bird_id' => $data['motherBirdId'],
            'date_of_birth' => $data['dateOfBirth'] ?: null,
            'purchase_date' => $data['purchaseDate'] ?: null,
            'health_status' => $data['healthStatus'],
            'description' => $data['description'] ?: null,
        ]);

        $this->closeCreateModal();
        $this->resetPage();
        $this->dispatch('bird-saved');
    }

    protected function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:120', 'required_without:ringNumber'],
            'ringNumber' => ['nullable', 'string', 'max:80', Rule::unique('birds', 'ring_number')->where('user_id', Auth::id()), 'required_without:name'],
            'species' => ['required', Rule::in(array_keys($this->mutations()))],
            'colorMutation' => ['required', Rule::in(array_merge(...array_values($this->mutations())))],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Baby Bird', 'Unknown'])],
            'fatherBirdId' => ['nullable', 'integer', Rule::exists('birds', 'id')->where('user_id', Auth::id())->where('gender', 'Male')],
            'motherBirdId' => ['nullable', 'integer', Rule::exists('birds', 'id')->where('user_id', Auth::id())->where('gender', 'Female')],
            'dateOfBirth' => ['nullable', 'date'],
            'purchaseDate' => ['nullable', 'date'],
            'healthStatus' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
        ];
    }

    public function render()
    {
        $birds = Bird::with('currentCage')
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query->where('name', 'like', "%{$this->search}%")->orWhere('ring_number', 'like', "%{$this->search}%")))
            ->when($this->speciesFilter, fn ($query) => $query->where('species', $this->speciesFilter))
            ->when($this->cageFilter, fn ($query) => $query->whereHas('currentCage', fn ($query) => $query->whereKey($this->cageFilter)))
            ->latest()
            ->paginate(12);

        return view('livewire.birds.index', [
            'birds' => $birds,
            'speciesOptions' => array_keys($this->mutations()),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
            'maleBirds' => Bird::query()->where('gender', 'Male')->orderBy('name')->get(),
            'femaleBirds' => Bird::query()->where('gender', 'Female')->orderBy('name')->get(),
        ]);
    }

    public function mutations(): array
    {
        $mutations = config('birds.species');

        foreach (IncubationSetting::query()->pluck('species') as $species) {
            $mutations[$species] ??= ['Normal'];
        }

        return $mutations;
    }

    private function resetForm(): void
    {
        $this->reset([
            'name', 'ringNumber', 'fatherBirdId', 'motherBirdId', 'dateOfBirth',
            'purchaseDate', 'description',
        ]);
        $this->species = 'Canary';
        $this->colorMutation = 'Normal';
        $this->gender = 'Unknown';
        $this->healthStatus = 'Healthy';
        $this->resetValidation();
    }
}
