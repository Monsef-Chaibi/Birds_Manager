<?php

namespace App\Livewire\Notes;

use App\Models\Bird;
use App\Models\Cage;
use App\Models\Note;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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
    public string $categoryFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public string $recordedAt = '';

    public string $category = 'General';

    public ?int $birdId = null;

    public ?int $cageId = null;

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $noteId): void
    {
        $note = Note::findOrFail($noteId);
        $this->editingId = $note->id;
        $this->title = $note->title;
        $this->description = $note->description;
        $this->recordedAt = $note->recorded_at->format('Y-m-d\TH:i');
        $this->category = $note->category;
        $this->birdId = $note->bird_id;
        $this->cageId = $note->cage_id;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function saveNote(): void
    {
        $data = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string'],
            'recordedAt' => ['required', 'date'],
            'category' => ['required', 'string', 'max:80'],
            'birdId' => ['nullable', Rule::exists('birds', 'id')->where('user_id', Auth::id())],
            'cageId' => ['nullable', Rule::exists('cages', 'id')->where('user_id', Auth::id())],
        ]);
        Note::updateOrCreate(['id' => $this->editingId], [
            'title' => $data['title'], 'description' => $data['description'],
            'recorded_at' => $data['recordedAt'], 'category' => $data['category'],
            'bird_id' => $data['birdId'], 'cage_id' => $data['cageId'],
        ]);
        $this->closeModal();
        $this->resetPage();
        $this->dispatch('note-saved');
    }

    public function deleteNote(int $noteId): void
    {
        Note::findOrFail($noteId)->delete();
    }

    public function render()
    {
        return view('livewire.notes.index', [
            'notes' => Note::with(['bird', 'cage'])
                ->when($this->search, fn ($query) => $query->where(fn ($query) => $query->where('title', 'like', "%{$this->search}%")->orWhere('description', 'like', "%{$this->search}%")))
                ->when($this->categoryFilter, fn ($query) => $query->where('category', $this->categoryFilter))
                ->latest('recorded_at')->paginate(15),
            'birds' => Bird::orderBy('name')->get(),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
            'categories' => Note::query()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'title', 'description', 'recordedAt', 'birdId', 'cageId']);
        $this->recordedAt = now()->format('Y-m-d\TH:i');
        $this->category = 'General';
        $this->resetValidation();
    }
}
