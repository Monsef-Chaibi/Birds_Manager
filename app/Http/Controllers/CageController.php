<?php

namespace App\Http\Controllers;

use App\Models\Bird;
use App\Models\Cage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CageController extends Controller
{
    public function index(Request $request)
    {
        $cages = Cage::withCount('currentBirds')->with('currentBirds')->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%$s%"))->latest()->paginate(12)->withQueryString();

        return view('cages.index', compact('cages'));
    }

    public function create(Request $request)
    {
        if ($request->boolean('modal')) {
            return view('cages._form', [
                'cage' => new Cage,
                'birds' => Bird::with('currentCage')->orderBy('name')->get(),
                'lockRelationships' => false,
                'nextCageName' => Cage::nextNumberedName(),
            ]);
        }

        return view('cages.form', [
            'cage' => new Cage,
            'birds' => Bird::with('currentCage')->orderBy('name')->get(),
            'lockRelationships' => false,
            'nextCageName' => Cage::nextNumberedName(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $birdIds = $data['bird_ids'] ?? [];
        unset($data['bird_ids']);
        $cage = DB::transaction(function () use ($data, $birdIds) {
            $cage = Cage::create($data + [
                'name' => Cage::nextNumberedName(),
                'capacity' => 10,
            ]);
            $this->syncBirds($cage, $birdIds);

            return $cage;
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Cage created.'), 'cage' => $cage]);
        }

        return redirect()->route('cages.show', $cage)->with('success', __('Cage created.'));
    }

    public function show(Cage $cage)
    {
        $cage->load(['currentBirds', 'activities' => fn ($q) => $q->with('birds')->latest('starts_at')->limit(8)]);

        if (request()->boolean('modal')) {
            return view('cages._show', compact('cage'));
        }

        return view('cages.show', compact('cage'));
    }

    public function edit(Request $request, Cage $cage)
    {
        if ($request->boolean('modal')) {
            return view('cages._form', [
                'cage' => $cage,
                'birds' => Bird::with('currentCage')->orderBy('name')->get(),
                'lockRelationships' => $request->boolean('lock_relationships'),
            ]);
        }

        return view('cages.form', [
            'cage' => $cage,
            'birds' => Bird::with('currentCage')->orderBy('name')->get(),
            'lockRelationships' => false,
        ]);
    }

    public function update(Request $request, Cage $cage)
    {
        if ($request->boolean('lock_relationships')) {
            $request->merge(['bird_ids' => $cage->currentBirds()->pluck('birds.id')->all()]);
        }

        $data = $this->validated($request);
        $birdIds = $data['bird_ids'] ?? [];
        unset($data['bird_ids']);
        DB::transaction(function () use ($cage, $data, $birdIds) {
            $cage->update($data);
            $this->syncBirds($cage, $birdIds);
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Cage updated.'), 'cage' => $cage]);
        }

        return redirect()->route('cages.show', $cage)->with('success', __('Cage updated.'));
    }

    public function destroy(Request $request, Cage $cage)
    {
        if ($cage->currentBirds()->exists()) {
            return back()->withErrors(['cage' => __('Move assigned birds before deleting this cage.')]);
        }

        if ($cage->breedingPairs()->exists() || $cage->eggs()->exists()) {
            return back()->withErrors(['cage' => __('This cage has breeding or egg history and cannot be deleted.')]);
        }

        $cage->delete();

        return $request->expectsJson() ? response()->json(['message' => __('Cage deleted.')]) : redirect()->route('cages.index')->with('success', __('Cage deleted.'));
    }

    private function validated(Request $request, bool $creating = false): array
    {
        $rules = [
            'bird_ids' => ['nullable', 'array', 'max:10'],
            'bird_ids.*' => ['integer', 'distinct', Rule::exists('birds', 'id')->where('user_id', Auth::id())],
        ];

        if (! $creating) {
            $rules['name'] = ['required', 'string', 'max:120', Rule::unique('cages', 'name')->where('user_id', Auth::id())->ignore($request->route('cage'))];
        }

        return $request->validate($rules);
    }

    private function syncBirds(Cage $cage, array $birdIds): void
    {
        $birdIds = array_values(array_unique(array_map('intval', $birdIds)));
        $currentIds = $cage->currentBirds()->pluck('birds.id')->all();
        $removeIds = array_diff($currentIds, $birdIds);
        if ($removeIds) {
            DB::table('cage_bird')->where('cage_id', $cage->id)->whereIn('bird_id', $removeIds)->whereNull('removed_at')->update(['removed_at' => now(), 'updated_at' => now()]);
        }
        foreach ($birdIds as $birdId) {
            if (in_array($birdId, $currentIds, true)) {
                continue;
            }
            $otherCage = Bird::findOrFail($birdId)->currentCage()->first();
            if ($otherCage && ! $otherCage->is($cage)) {
                throw ValidationException::withMessages([
                    'bird_ids' => __('Bird :bird is already assigned to :cage.', [
                        'bird' => $birdId,
                        'cage' => $otherCage->name,
                    ]),
                ]);
            }
            $cage->birds()->attach($birdId, ['assigned_at' => now()]);
        }
    }
}
