<?php

namespace App\Http\Controllers;

use App\Models\Bird;
use App\Models\Cage;
use App\Models\Egg;
use App\Models\IncubationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BirdController extends Controller
{
    public function index(Request $request)
    {
        $birds = Bird::with('currentCage')->when($request->search, fn ($q, $search) => $q->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('ring_number', 'like', "%$search%")))
            ->when($request->species, fn ($q, $value) => $q->where('species', $value))->when($request->gender, fn ($q, $value) => $q->where('gender', $value))
            ->when($request->cage_id, fn ($q, $value) => $q->whereHas('currentCage', fn ($q) => $q->where('cages.id', $value)))->latest()->paginate(12)->withQueryString();

        return view('birds.index', [
            'birds' => $birds,
            'species' => Bird::query()->distinct()->orderBy('species')->pluck('species'),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $egg = $this->eggFromRequest($request);
        $bird = $egg
            ? new Bird([
                'species' => $egg->species,
                'father_bird_id' => $egg->father_bird_id,
                'mother_bird_id' => $egg->mother_bird_id,
                'date_of_birth' => $egg->hatched_at?->toDateString(),
            ])
            : new Bird;

        if ($request->boolean('modal')) {
            return view('birds._form', $this->formData($bird, $egg));
        }

        return view('birds.form', $this->formData($bird, $egg));
    }

    public function store(Request $request)
    {
        $egg = $this->eggFromRequest($request);
        $data = $this->validated($request, null, $egg);
        unset($data['egg_id']);

        if ($egg) {
            $bird = DB::transaction(function () use ($egg, $data): Bird {
                $lockedEgg = Egg::query()->lockForUpdate()->findOrFail($egg->id);

                if ($lockedEgg->status !== 'Hatched' || $lockedEgg->hatched_bird_id !== null) {
                    throw ValidationException::withMessages(['egg_id' => __('This egg must be hatched and not already linked to a bird.')]);
                }

                if (! $lockedEgg->hatched_at) {
                    throw ValidationException::withMessages([
                        'egg_id' => __('Record the actual hatching date on the egg before creating its bird.'),
                    ]);
                }

                $data['species'] = $lockedEgg->species;
                $data['father_bird_id'] = $lockedEgg->father_bird_id;
                $data['mother_bird_id'] = $lockedEgg->mother_bird_id;
                $data['date_of_birth'] = $lockedEgg->hatched_at->toDateString();
                $bird = Bird::create($data);
                $lockedEgg->update(['hatched_bird_id' => $bird->id]);

                return $bird;
            });
        } else {
            $bird = Bird::create($data);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Bird added to your collection.'), 'bird' => $bird]);
        }

        return redirect()->route('birds.show', $bird)->with('success', __('Bird added to your collection.'));
    }

    public function show(Request $request, Bird $bird)
    {
        $bird->load([
            'currentCage',
            'fatherBird',
            'motherBird',
            'fatheredBirds',
            'motheredBirds',
        ]);
        $children = $bird->fatheredBirds->merge($bird->motheredBirds)->unique('id')->sortBy('name')->values();

        if ($request->boolean('modal')) {
            return view('birds._show', compact('bird', 'children'));
        }

        $bird->load([
            'activities' => fn ($query) => $query->latest('starts_at')->limit(8),
            'notes' => fn ($query) => $query->latest('recorded_at')->limit(8),
        ]);

        return view('birds.show', ['bird' => $bird, 'children' => $children, 'cages' => Cage::orderBy('name')->get()]);
    }

    public function edit(Request $request, Bird $bird)
    {
        if ($request->boolean('modal')) {
            $bird->loadMissing(['fatherBird', 'motherBird']);

            return view('birds._form', $this->formData($bird, null, $request->boolean('lock_relationships')));
        }

        return view('birds.form', $this->formData($bird, null));
    }

    public function update(Request $request, Bird $bird)
    {
        if ($request->boolean('lock_relationships')) {
            $request->merge([
                'father_bird_id' => $bird->father_bird_id,
                'mother_bird_id' => $bird->mother_bird_id,
            ]);
        }

        $bird->update($this->validated($request, $bird));

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Bird profile updated.'), 'bird' => $bird]);
        }

        return redirect()->route('birds.show', $bird)->with('success', __('Bird profile updated.'));
    }

    public function destroy(Request $request, Bird $bird)
    {
        if ($bird->fatheredBirds()->exists()
            || $bird->motheredBirds()->exists()
            || $bird->breedingPairsAsMale()->exists()
            || $bird->breedingPairsAsFemale()->exists()
            || $bird->eggsAsFather()->exists()
            || $bird->eggsAsMother()->exists()
            || Egg::where('hatched_bird_id', $bird->id)->exists()) {
            return back()->withErrors(['bird' => __('This bird is part of breeding history and cannot be deleted.')]);
        }

        $bird->delete();

        return $request->expectsJson() ? response()->json(['message' => __('Bird removed.')]) : redirect()->route('birds.index')->with('success', __('Bird removed.'));
    }

    public function assign(Request $request, Bird $bird)
    {
        $data = $request->validate([
            'cage_id' => ['required', Rule::exists('cages', 'id')->where('user_id', Auth::id())],
        ]);
        $cage = Cage::findOrFail($data['cage_id']);
        $currentCage = $bird->currentCage()->first();
        if ($currentCage?->is($cage)) {
            return $request->expectsJson() ? response()->json(['message' => __('Bird is already assigned to this cage.')]) : back()->with('success', __('Bird is already assigned to this cage.'));
        }
        if ($cage->currentBirds()->count() >= $cage->capacity) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('This cage has reached its capacity.'), 'errors' => ['cage_id' => [__('This cage has reached its capacity.')]]], 422);
            }

            return back()->withErrors(['cage_id' => __('This cage has reached its capacity.')]);
        }
        if ($currentCage) {
            $bird->currentCage()->updateExistingPivot($currentCage->id, ['removed_at' => now()]);
        }
        $bird->cages()->attach($cage->id, ['assigned_at' => now()]);

        $message = __('Assigned :bird to :cage.', ['bird' => $bird->name, 'cage' => $cage->name]);

        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('success', $message);
    }

    public function assignment(Request $request, Bird $bird)
    {
        return view('birds._assignment', [
            'bird' => $bird,
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
        ]);
    }

    public function unassign(Request $request, Bird $bird)
    {
        if ($cage = $bird->currentCage()->first()) {
            $bird->currentCage()->updateExistingPivot($cage->id, ['removed_at' => now()]);
        }

        return $request->expectsJson() ? response()->json(['message' => __('Cage assignment removed.')]) : back()->with('success', __('Cage assignment removed.'));
    }

    private function validated(Request $request, ?Bird $bird = null, ?Egg $egg = null): array
    {
        $speciesMutations = $this->speciesMutations($egg);
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120', 'required_without:ring_number'],
            'ring_number' => ['nullable', 'string', 'max:80', Rule::unique('birds')->where('user_id', Auth::id())->ignore($bird), 'required_without:name'],
            'species' => ['required', Rule::in(array_keys($speciesMutations))],
            'color_mutations' => ['required', Rule::in($speciesMutations[$egg?->species ?? $request->input('species')] ?? [])],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Baby Bird', 'Unknown'])],
            'date_of_birth' => ['nullable', 'date'],
            'purchase_date' => ['nullable', 'date'],
            'health_status' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
            'father_bird_id' => ['nullable', 'integer', Rule::exists('birds', 'id')->where('user_id', Auth::id())->where('gender', 'Male')],
            'mother_bird_id' => ['nullable', 'integer', Rule::exists('birds', 'id')->where('user_id', Auth::id())->where('gender', 'Female')],
            'egg_id' => ['nullable', 'integer', Rule::exists('eggs', 'id')->where('user_id', Auth::id())],
        ]);

        if ($bird) {
            $parentErrors = [];

            if ((int) ($data['father_bird_id'] ?? 0) === $bird->id) {
                $parentErrors['father_bird_id'] = __('A bird cannot be its own parent.');
            }

            if ((int) ($data['mother_bird_id'] ?? 0) === $bird->id) {
                $parentErrors['mother_bird_id'] = __('A bird cannot be its own parent.');
            }

            if ($parentErrors !== []) {
                throw ValidationException::withMessages($parentErrors);
            }
        }

        if ($bird && $bird->gender === 'Male' && $data['gender'] !== 'Male'
            && ($bird->fatheredBirds()->exists() || $bird->eggsAsFather()->exists()
                || $bird->breedingPairsAsMale()->exists())) {
            throw ValidationException::withMessages(['gender' => __('This bird is recorded as a father and must remain male.')]);
        }

        if ($bird && $bird->gender === 'Female' && $data['gender'] !== 'Female'
            && ($bird->motheredBirds()->exists() || $bird->eggsAsMother()->exists()
                || $bird->breedingPairsAsFemale()->exists())) {
            throw ValidationException::withMessages(['gender' => __('This bird is recorded as a mother and must remain female.')]);
        }

        $data['health_status'] = ($data['health_status'] ?? null) ?: ($bird?->health_status ?? 'Healthy');

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Bird $bird, ?Egg $egg, bool $lockRelationships = false): array
    {
        $formData = [
            'bird' => $bird,
            'cages' => Cage::orderBy('name')->get(),
            'maleBirds' => Bird::query()->where('gender', 'Male')->when($bird->exists, fn ($query) => $query->where('id', '!=', $bird->id))->orderBy('name')->get(),
            'femaleBirds' => Bird::query()->where('gender', 'Female')->when($bird->exists, fn ($query) => $query->where('id', '!=', $bird->id))->orderBy('name')->get(),
            'speciesMutations' => $this->speciesMutations($egg),
            'egg' => $egg,
            'lockRelationships' => $lockRelationships,
        ];

        return $formData;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function speciesMutations(?Egg $egg = null): array
    {
        $speciesMutations = config('birds.species');

        foreach (IncubationSetting::query()->pluck('species') as $species) {
            $speciesMutations[$species] ??= ['Normal'];
        }

        if ($egg) {
            $speciesMutations[$egg->species] ??= ['Normal'];
        }

        return $speciesMutations;
    }

    private function eggFromRequest(Request $request): ?Egg
    {
        if (! $request->filled('egg_id')) {
            return null;
        }

        $egg = Egg::with(['fatherBird', 'motherBird'])->findOrFail($request->integer('egg_id'));

        if ($egg->status !== 'Hatched' || $egg->hatched_bird_id !== null) {
            throw ValidationException::withMessages(['egg_id' => __('Only unlinked hatched eggs can be used to create a bird.')]);
        }

        return $egg;
    }
}
