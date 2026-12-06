<?php

namespace App\Http\Controllers;

use App\Models\Bird;
use App\Models\Cage;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    public function index(Request $request)
    {
        $notes = Note::with(['bird', 'cage'])->when($request->search, fn ($q, $s) => $q->where('title', 'like', "%$s%")->orWhere('description', 'like', "%$s%"))->when($request->category, fn ($q, $v) => $q->where('category', $v))->latest('recorded_at')->paginate(15)->withQueryString();

        return view('notes.index', ['notes' => $notes, 'categories' => Note::distinct()->orderBy('category')->pluck('category')]);
    }

    public function create(Request $request)
    {
        if ($request->boolean('modal')) {
            $lockRelationships = $request->boolean('lock_relationships');
            $lockBird = $lockRelationships && $request->boolean('lock_bird');
            $lockCage = $lockRelationships && $request->boolean('lock_cage');

            return view('notes._form', [
                'note' => new Note(['recorded_at' => now(), 'bird_id' => $request->bird_id, 'cage_id' => $request->cage_id]),
                'birds' => Bird::orderBy('name')->get(),
                'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
                'lockBird' => $lockBird,
                'lockCage' => $lockCage,
                'lockRelationships' => $lockRelationships,
                'lockedBirdId' => $lockBird && $request->filled('bird_id') ? $request->integer('bird_id') : null,
                'lockedCageId' => $lockCage && $request->filled('cage_id') ? $request->integer('cage_id') : null,
            ]);
        }

        return view('notes.form', [
            'note' => new Note(['recorded_at' => now()]),
            'birds' => Bird::orderBy('name')->get(),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->boolean('lock_relationships')) {
            $lockedRelationships = [];

            if ($request->boolean('lock_bird')) {
                $birdId = $request->query('bird_id');
                $lockedRelationships['bird_id'] = $birdId !== null && $birdId !== ''
                    ? (int) $birdId
                    : null;
            }

            if ($request->boolean('lock_cage')) {
                $cageId = $request->query('cage_id');
                $lockedRelationships['cage_id'] = $cageId !== null && $cageId !== ''
                    ? (int) $cageId
                    : null;
            }

            $request->merge($lockedRelationships);
        }

        Note::create($this->validated($request));

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Note saved to the activity history.')]);
        }

        return redirect()->route('notes.index')->with('success', __('Note saved to the activity history.'));
    }

    public function edit(Request $request, Note $note)
    {
        if ($request->boolean('modal')) {
            return view('notes._form', [
                'note' => $note,
                'birds' => Bird::orderBy('name')->get(),
                'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
                'lockBird' => false,
                'lockCage' => false,
                'lockRelationships' => false,
                'lockedBirdId' => null,
                'lockedCageId' => null,
            ]);
        }

        return view('notes.form', [
            'note' => $note,
            'birds' => Bird::orderBy('name')->get(),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Note $note)
    {
        $note->update($this->validated($request));

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Note updated.'), 'note' => $note]);
        }

        return redirect()->route('notes.index')->with('success', __('Note updated.'));
    }

    public function destroy(Request $request, Note $note)
    {
        $note->delete();

        return $request->expectsJson() ? response()->json(['message' => __('Note removed.')]) : back()->with('success', __('Note removed.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate(['title' => ['required', 'string', 'max:160'], 'description' => ['required', 'string'], 'recorded_at' => ['required', 'date'], 'category' => ['required', 'string', 'max:80'], 'bird_id' => ['nullable', Rule::exists('birds', 'id')->where('user_id', Auth::id())], 'cage_id' => ['nullable', Rule::exists('cages', 'id')->where('user_id', Auth::id())]]);
    }
}
