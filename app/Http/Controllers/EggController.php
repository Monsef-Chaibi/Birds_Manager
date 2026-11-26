<?php

namespace App\Http\Controllers;

use App\Models\Bird;
use App\Models\Cage;
use App\Models\Egg;
use App\Models\IncubationSetting;
use App\Services\EggIncubationCalculator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EggController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'cage_id' => ['nullable', 'integer', 'exists:cages,id'],
            'species' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(Egg::STATUSES)],
        ]);

        return view('eggs.index', [
            'eggs' => Egg::with(['cage', 'fatherBird', 'motherBird', 'hatchedBird'])
                ->when($filters['cage_id'] ?? null, fn ($query, $cageId) => $query->where('cage_id', $cageId))
                ->when($filters['species'] ?? null, fn ($query, $species) => $query->where('species', $species))
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->latest('laying_date')
                ->paginate(15)
                ->withQueryString(),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
            'speciesOptions' => Egg::query()->distinct()->orderBy('species')->pluck('species'),
            'statuses' => Egg::STATUSES,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request)
    {
        $cages = Cage::with('currentBirds')->orderBy('name')->get();
        $settings = IncubationSetting::query()->orderBy('species')->get();

        $formData = [
            'egg' => new Egg(['status' => 'Incubating']),
            'cageBirds' => $this->cageBirdOptions($cages),
            'cageOptions' => $this->cagePickerOptions($cages),
            'initialFatherBirdId' => old('father_bird_id', ''),
            'initialMotherBirdId' => old('mother_bird_id', ''),
            'settings' => $settings,
            'speciesSettings' => $this->speciesSettings($settings),
            'cages' => $cages,
            'modal' => $request->boolean('modal'),
        ];

        return $request->boolean('modal')
            ? view('eggs._form', $formData)
            : view('eggs.form', $formData);
    }

    public function store(Request $request, EggIncubationCalculator $calculator)
    {
        $data = $this->validated($request);
        $data['cage_id'] = (int) $data['cage_id'];
        $data['father_bird_id'] = (int) $data['father_bird_id'];
        $data['mother_bird_id'] = (int) $data['mother_bird_id'];

        $egg = DB::transaction(function () use ($data, $calculator): Egg {
            $cage = Cage::query()->lockForUpdate()->findOrFail($data['cage_id']);
            $selectedBirds = $cage->currentBirds()
                ->whereKey([$data['father_bird_id'], $data['mother_bird_id']])
                ->orderBy('birds.id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (! $selectedBirds->has($data['father_bird_id'])) {
                throw ValidationException::withMessages([
                    'father_bird_id' => __('Choose a male bird currently assigned to the selected cage.'),
                ]);
            }

            if (! $selectedBirds->has($data['mother_bird_id'])) {
                throw ValidationException::withMessages([
                    'mother_bird_id' => __('Choose a female bird currently assigned to the selected cage.'),
                ]);
            }

            $father = $selectedBirds->get($data['father_bird_id']);
            $mother = $selectedBirds->get($data['mother_bird_id']);

            if ($father->gender !== 'Male' || $mother->gender !== 'Female') {
                throw ValidationException::withMessages([
                    'father_bird_id' => __('The father must be male and the mother must be female.'),
                ]);
            }

            $species = $father->species === $mother->species
                ? $father->species
                : ($data['species'] ?? null);

            if (! $species) {
                throw ValidationException::withMessages([
                    'species' => __('Select the egg species for this mixed-species pair.'),
                ]);
            }

            return $cage->eggs()->create(array_merge([
                'father_bird_id' => $father->id,
                'mother_bird_id' => $mother->id,
                'species' => $species,
                'laying_date' => $data['laying_date'],
                'incubation_start_date' => $data['incubation_start_date'],
                'status' => 'Incubating',
                'notes' => $data['notes'] ?? null,
            ], $calculator->calculate($species, $data['incubation_start_date'])));
        });

        $egg->load(['cage', 'fatherBird', 'motherBird']);

        return $request->expectsJson()
            ? response()->json([
                'message' => __('Egg registered.'),
                'egg' => $egg,
                'rowHtml' => view('eggs._row', compact('egg'))->render(),
            ], 201)
            : redirect()->route('eggs.show', $egg)->with('success', __('Egg registered.'));
    }

    public function show(Egg $egg)
    {
        $egg->load(['cage', 'fatherBird', 'motherBird', 'hatchedBird']);

        return view('eggs.show', compact('egg'));
    }

    public function details(Egg $egg)
    {
        $egg->load(['cage', 'fatherBird', 'motherBird', 'hatchedBird']);

        return view('eggs._details', compact('egg'));
    }

    public function edit(Egg $egg)
    {
        $egg->load(['cage', 'fatherBird', 'motherBird']);
        $settings = IncubationSetting::query()->orderBy('species')->get();

        return view('eggs.form', [
            'egg' => $egg,
            'cageBirds' => [
                (string) $egg->cage_id => $this->birdOptions(collect([$egg->fatherBird, $egg->motherBird])),
            ],
            'initialFatherBirdId' => (string) $egg->father_bird_id,
            'initialMotherBirdId' => (string) $egg->mother_bird_id,
            'settings' => $settings,
            'speciesSettings' => $this->speciesSettings($settings),
            'cages' => collect([$egg->cage]),
        ]);
    }

    public function update(Request $request, Egg $egg, EggIncubationCalculator $calculator)
    {
        $data = $this->validated($request, true);

        if ($egg->hatched_bird_id && $data['status'] !== 'Hatched') {
            throw ValidationException::withMessages([
                'status' => __('An egg linked to a bird must remain marked as hatched.'),
            ]);
        }

        $hatchedAt = null;
        if ($data['status'] === 'Hatched') {
            $hatchedAt = $data['hatched_at']
                ?? ($egg->status === 'Hatched' ? $egg->hatched_at?->toDateString() : today()->toDateString());
        }

        $attributes = array_merge([
            'species' => $data['species'],
            'laying_date' => $data['laying_date'],
            'incubation_start_date' => $data['incubation_start_date'],
            'hatched_at' => $hatchedAt,
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
        ], $calculator->calculate($data['species'], $data['incubation_start_date']));

        DB::transaction(function () use ($egg, $attributes, $hatchedAt): void {
            $egg->update($attributes);

            if ($egg->hatched_bird_id && $hatchedAt) {
                $egg->hatchedBird()->update(['date_of_birth' => $hatchedAt]);
            }
        });

        return $request->expectsJson()
            ? response()->json(['message' => __('Egg updated.'), 'egg' => $egg->fresh()])
            : redirect()->route('eggs.show', $egg)->with('success', __('Egg updated.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $updating = false): array
    {
        return $request->validate([
            ...($updating ? [] : ['cage_id' => ['required', 'integer', 'exists:cages,id']]),
            ...($updating ? [] : [
                'father_bird_id' => ['required', 'integer', Rule::exists('birds', 'id')->where('gender', 'Male')],
                'mother_bird_id' => ['required', 'integer', Rule::exists('birds', 'id')->where('gender', 'Female'), 'different:father_bird_id'],
            ]),
            'species' => [$updating ? 'required' : 'nullable', 'string', 'max:120'],
            'laying_date' => ['required', 'date'],
            'incubation_start_date' => ['required', 'date', 'after_or_equal:laying_date'],
            'status' => [$updating ? 'required' : 'sometimes', Rule::in(Egg::STATUSES)],
            'hatched_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
    }

    /**
     * @return array<string, array<int, array{id: string, name: string, ringNumber: string, species: string, gender: string}>>
     */
    private function cageBirdOptions(Collection $cages): array
    {
        return $cages->mapWithKeys(fn (Cage $cage) => [
            (string) $cage->id => $this->birdOptions($cage->currentBirds),
        ])->all();
    }

    /**
     * @return array<int, array{id: string, name: string, birds: array<int, array{id: string, name: string, ringNumber: string, species: string, gender: string}>}>
     */
    private function cagePickerOptions(Collection $cages): array
    {
        return $cages->map(fn (Cage $cage): array => [
            'id' => (string) $cage->id,
            'name' => $cage->name,
            'birds' => $this->birdOptions($cage->currentBirds),
        ])->values()->all();
    }

    /**
     * @param  iterable<Bird>  $birds
     * @return array<int, array{id: string, name: string, ringNumber: string, species: string, gender: string}>
     */
    private function birdOptions(iterable $birds): array
    {
        return collect($birds)->map(fn (Bird $bird) => [
            'id' => (string) $bird->id,
            'name' => $bird->name ?: 'Unnamed bird',
            'ringNumber' => $bird->ring_number ?: 'No ring',
            'species' => $bird->species,
            'gender' => $bird->gender,
        ])->values()->all();
    }

    /**
     * @return array<string, array{minimum_days: int, maximum_days: int}>
     */
    private function speciesSettings(Collection $settings): array
    {
        return $settings
            ->mapWithKeys(fn (IncubationSetting $setting) => [
                $setting->species => [
                    'minimum_days' => $setting->minimum_days,
                    'maximum_days' => $setting->maximum_days,
                ],
            ])
            ->all();
    }
}
