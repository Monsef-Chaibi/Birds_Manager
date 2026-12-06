<?php

namespace App\Livewire\FeedingPrograms;

use App\Models\Bird;
use App\Models\Cage;
use App\Models\FeedingOccurrence;
use App\Models\FeedingProgram;
use App\Models\Food;
use App\Services\FeedingOccurrenceGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    #[Url(as: 'search')]
    public string $search = '';

    public string $statusFilter = '';

    public string $weekStart = '';

    public bool $showProgramModal = false;

    public bool $showFoodModal = false;

    public bool $showDayModal = false;

    public bool $showProgramDetailsModal = false;

    public bool $modalOnly = false;

    public ?int $editingProgramId = null;

    public ?int $editingFoodId = null;

    public ?int $selectedProgramId = null;

    public string $selectedDate = '';

    public string $programName = '';

    public string $recurrenceType = 'weekly';

    public ?int $intervalNumber = null;

    public array $weekdays = [];

    public string $startsOn = '';

    public string $endsOn = '';

    public string $programNotes = '';

    public array $selectedBirdIds = [];

    public array $selectedCageIds = [];

    #[Locked]
    public ?int $contextBirdId = null;

    #[Locked]
    public ?int $contextCageId = null;

    #[Locked]
    public array $contextBirdIds = [];

    #[Locked]
    public array $contextCageIds = [];

    #[Locked]
    public bool $lockContextRelationships = false;

    public array $items = [];

    public string $foodName = '';

    public string $foodNameAr = '';

    public string $foodCategory = 'Seeds and Normal Food';

    public string $foodDescription = '';

    public string $foodNotes = '';

    public string $foodSearch = '';

    public string $foodCategoryFilter = '';

    public function mount(
        ?int $contextBirdId = null,
        ?int $contextCageId = null,
        bool $modalOnly = false,
        array $contextBirdIds = [],
        array $contextCageIds = [],
        bool $lockContextRelationships = false,
    ): void {
        $this->weekStart = Carbon::today()->startOfWeek()->toDateString();
        $this->startsOn = Carbon::today()->toDateString();
        $this->contextBirdId = $contextBirdId ?? (request()->integer('bird_id') ?: null);
        $this->contextCageId = $contextCageId ?? (request()->integer('cage_id') ?: null);
        $this->contextBirdIds = $this->contextIds($contextBirdIds, $this->contextBirdId);
        $this->contextCageIds = $this->contextIds($contextCageIds, $this->contextCageId);
        $this->contextBirdId ??= $this->contextBirdIds[0] ?? null;
        $this->contextCageId ??= $this->contextCageIds[0] ?? null;
        $this->modalOnly = $modalOnly;
        $this->lockContextRelationships = $lockContextRelationships || $modalOnly;
        $this->addItem();
    }

    public function addItem(): void
    {
        $this->items[] = [
            'food_id' => '',
            'food_name' => '',
            'quantity' => '',
            'instructions' => '',
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    #[On('open-profile-feeding-program-modal')]
    public function openCreateProgram(): void
    {
        $this->resetProgramForm();
        $this->selectedBirdIds = $this->lockContextRelationships
            ? $this->contextBirdIds
            : ($this->contextBirdId ? [$this->contextBirdId] : []);
        $this->selectedCageIds = $this->lockContextRelationships
            ? $this->contextCageIds
            : ($this->contextCageId ? [$this->contextCageId] : []);
        $this->addItem();
        $this->showProgramModal = true;
    }

    public function openEditProgram(int $programId): void
    {
        $program = FeedingProgram::with('items')->findOrFail($programId);
        $this->showProgramDetailsModal = false;
        $this->showDayModal = false;
        $this->editingProgramId = $program->id;
        $this->programName = $program->name;
        $this->recurrenceType = $program->recurrence_type;
        $this->intervalNumber = $program->interval_number;
        $this->weekdays = $program->weekdays ?? [];
        $this->startsOn = $program->starts_on->toDateString();
        $this->endsOn = $program->ends_on?->toDateString() ?? '';
        $this->programNotes = $program->notes ?? '';
        $this->selectedBirdIds = $program->birds()->pluck('birds.id')->map(fn ($id): int => (int) $id)->all();
        $this->selectedCageIds = $program->cages()->pluck('cages.id')->map(fn ($id): int => (int) $id)->all();
        $this->items = $program->items->map(fn ($item) => [
            'food_id' => $item->food_id ?? '',
            'food_name' => $item->food_name,
            'quantity' => $item->quantity ?? '',
            'instructions' => $item->instructions ?? '',
        ])->all();
        $this->resetValidation();
        $this->showProgramModal = true;
    }

    public function saveProgram(FeedingOccurrenceGenerator $generator): void
    {
        if ($this->lockContextRelationships) {
            $this->selectedBirdIds = $this->contextBirdIds;
            $this->selectedCageIds = $this->contextCageIds;
        }

        $data = $this->validate([
            'programName' => ['required', 'string', 'max:160'],
            'recurrenceType' => ['required', 'in:weekly,daily,weekdays,every_days,every_weeks,every_months'],
            'intervalNumber' => ['nullable', 'integer', 'min:1', 'required_if:recurrenceType,every_days,every_weeks,every_months'],
            'weekdays' => ['array'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'startsOn' => ['required', 'date'],
            'endsOn' => ['nullable', 'date', 'after_or_equal:startsOn'],
            'selectedBirdIds' => ['array'],
            'selectedBirdIds.*' => ['integer', 'distinct', Rule::exists('birds', 'id')->where('user_id', Auth::id())],
            'selectedCageIds' => ['array'],
            'selectedCageIds.*' => ['integer', 'distinct', Rule::exists('cages', 'id')->where('user_id', Auth::id())],
            'items' => ['required', 'array', 'min:1'],
            'items.*.food_name' => ['nullable', 'string', 'max:160'],
            'items.*.food_id' => ['nullable', Rule::exists('foods', 'id')->where(fn ($query) => $query
                ->where('is_global', true)
                ->orWhere('user_id', Auth::id()))],
            'items.*.quantity' => ['nullable', 'string', 'max:80'],
            'items.*.instructions' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['selectedBirdIds'] = array_map('intval', $data['selectedBirdIds']);
        $data['selectedCageIds'] = array_map('intval', $data['selectedCageIds']);
        if (in_array($data['recurrenceType'], ['weekly', 'weekdays'], true) && $data['weekdays'] === []) {
            $this->addError('weekdays', __('Select at least one weekday.'));

            return;
        }

        $data['items'] = array_map(function (array $item): array {
            $food = ! empty($item['food_id']) ? Food::find($item['food_id']) : null;
            $item['food_name'] = $food?->name ?: trim((string) ($item['food_name'] ?? ''));

            if ($item['food_name'] === '') {
                $this->addError('items', __('Each food item must have a selected food.'));
            }

            return $item;
        }, $data['items']);

        if ($this->getErrorBag()->has('items')) {
            return;
        }

        DB::transaction(function () use ($data, $generator): void {
            $program = $this->editingProgramId
                ? FeedingProgram::findOrFail($this->editingProgramId)
                : new FeedingProgram(['status' => 'active']);
            $program->fill([
                'name' => $data['programName'],
                'recurrence_type' => $data['recurrenceType'],
                'interval_number' => $data['intervalNumber'],
                'weekdays' => $data['weekdays'],
                'starts_on' => $data['startsOn'],
                'ends_on' => $data['endsOn'] ?: null,
                'notes' => $this->programNotes,
            ])->save();
            $program->items()->delete();
            $program->items()->createMany(array_map(fn ($item, $index) => $item + ['sort_order' => $index], $data['items'], array_keys($data['items'])));
            $program->birds()->sync($data['selectedBirdIds']);
            $program->cages()->sync($data['selectedCageIds']);
            $program->occurrences()->where('status', 'pending')->whereDate('scheduled_for', '>=', today())->delete();
            $generator->generate(Carbon::today()->toImmutable());
        });

        $this->closeProgramModal();
        $this->dispatch('notify', message: __('Feeding program saved.'), type: 'success');

        if ($this->modalOnly) {
            $this->dispatch('bird-manager:changed');
        }
    }

    public function toggleProgram(int $programId): void
    {
        $program = FeedingProgram::findOrFail($programId);
        $program->update(['status' => $program->status === 'active' ? 'paused' : 'active']);
    }

    public function selectAllBirds(): void
    {
        if ($this->lockContextRelationships) {
            $this->selectedBirdIds = $this->contextBirdIds;

            return;
        }

        $this->selectedBirdIds = Bird::orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public function clearBirds(): void
    {
        $this->selectedBirdIds = $this->lockContextRelationships ? $this->contextBirdIds : [];
    }

    public function selectAllCages(): void
    {
        if ($this->lockContextRelationships) {
            $this->selectedCageIds = $this->contextCageIds;

            return;
        }

        $this->selectedCageIds = Cage::orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public function clearCages(): void
    {
        $this->selectedCageIds = $this->lockContextRelationships ? $this->contextCageIds : [];
    }

    public function deleteProgram(int $programId): void
    {
        FeedingProgram::findOrFail($programId)->delete();
        $this->dispatch('notify', message: __('Feeding program deleted.'), type: 'success');
    }

    public function markCompleted(int $occurrenceId): void
    {
        FeedingOccurrence::findOrFail($occurrenceId)->update(['status' => 'completed', 'completed_at' => now()]);
    }

    public function skipOccurrence(int $occurrenceId): void
    {
        FeedingOccurrence::findOrFail($occurrenceId)->update(['status' => 'skipped']);
    }

    public function openCreateFood(): void
    {
        $this->reset(['editingFoodId', 'foodName', 'foodNameAr', 'foodDescription', 'foodNotes']);
        $this->foodCategory = 'Seeds and Normal Food';
        $this->showFoodModal = true;
    }

    public function openDay(string $date): void
    {
        $this->selectedDate = Carbon::parse($date)->toDateString();
        $this->showDayModal = true;
    }

    public function openProgramDetails(int $programId): void
    {
        FeedingProgram::findOrFail($programId);
        $this->selectedProgramId = $programId;
        $this->showProgramDetailsModal = true;
    }

    public function closeDetails(): void
    {
        $this->showDayModal = false;
        $this->showProgramDetailsModal = false;
        $this->selectedProgramId = null;
        $this->selectedDate = '';
    }

    public function saveFood(): void
    {
        $data = $this->validate([
            'foodName' => ['required', 'string', 'max:160'],
            'foodNameAr' => ['nullable', 'string', 'max:160'],
            'foodCategory' => ['required', 'string', 'max:80'],
            'foodDescription' => ['nullable', 'string', 'max:1000'],
            'foodNotes' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->validate([
            'foodName' => [
                'required',
                'string',
                'max:160',
                Rule::unique('foods', 'name')
                    ->where(fn ($query) => $query
                        ->where('category', $data['foodCategory'])
                        ->where('user_id', Auth::id()))
                    ->ignore($this->editingFoodId),
            ],
        ]);
        $food = $this->editingFoodId
            ? Food::query()->where('user_id', Auth::id())->findOrFail($this->editingFoodId)
            : new Food;
        $food->fill([
            'name' => $data['foodName'],
            'name_ar' => $data['foodNameAr'] ?: null,
            'category' => $data['foodCategory'],
            'description' => $data['foodDescription'] ?: null,
            'notes' => $data['foodNotes'] ?: null,
            'active' => true,
        ])->save();
        $this->showFoodModal = false;
        $this->resetValidation();
        $this->dispatch('notify', message: __('Food item saved.'), type: 'success');
    }

    public function editFood(int $foodId): void
    {
        $food = Food::query()->where('user_id', Auth::id())->findOrFail($foodId);
        $this->editingFoodId = $food->id;
        $this->foodName = $food->name;
        $this->foodNameAr = $food->name_ar ?? '';
        $this->foodCategory = $food->category;
        $this->foodDescription = $food->description ?? '';
        $this->foodNotes = $food->notes ?? '';
        $this->showFoodModal = true;
    }

    public function deleteFood(int $foodId): void
    {
        $food = Food::query()->where('user_id', Auth::id())->findOrFail($foodId);
        if ($food->items()->exists() || $food->occurrences()->exists()) {
            $food->update(['active' => false]);
            $this->dispatch('notify', message: __('Food item archived because it is used by a feeding program.'), type: 'success');

            return;
        }

        $food->delete();
        $this->dispatch('notify', message: __('Food item deleted.'), type: 'success');
    }

    public function closeProgramModal(): void
    {
        $this->showProgramModal = false;
        $this->resetValidation();
    }

    public function render()
    {
        if ($this->modalOnly) {
            return view('livewire.feeding-programs.index', [
                'foods' => Food::query()
                    ->where('active', true)
                    ->when($this->foodSearch, fn ($query) => $query->where(fn ($query) => $query
                        ->where('name', 'like', "%{$this->foodSearch}%")
                        ->orWhere('name_ar', 'like', "%{$this->foodSearch}%")))
                    ->when($this->foodCategoryFilter, fn ($query) => $query->where('category', $this->foodCategoryFilter))
                    ->orderBy('category')->orderBy('name')->get(),
                'foodCategories' => Food::query()->select('category')->distinct()->orderBy('category')->pluck('category'),
                'birds' => Bird::orderBy('name')->get(),
                'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
            ]);
        }

        app(FeedingOccurrenceGenerator::class)->generate(Carbon::today()->toImmutable());
        $week = Carbon::parse($this->weekStart);

        return view('livewire.feeding-programs.index', [
            'programs' => FeedingProgram::with(['items.food', 'birds', 'cages'])
                ->when($this->search, fn ($query) => $query->where('name', 'like', "%{$this->search}%"))
                ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
                ->orderBy('starts_on')->get(),
            'foods' => Food::query()
                ->where('active', true)
                ->when($this->foodSearch, fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$this->foodSearch}%")
                    ->orWhere('name_ar', 'like', "%{$this->foodSearch}%")))
                ->when($this->foodCategoryFilter, fn ($query) => $query->where('category', $this->foodCategoryFilter))
                ->orderBy('category')->orderBy('name')->get(),
            'foodCatalog' => Food::query()
                ->when($this->foodSearch, fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$this->foodSearch}%")
                    ->orWhere('name_ar', 'like', "%{$this->foodSearch}%")))
                ->when($this->foodCategoryFilter, fn ($query) => $query->where('category', $this->foodCategoryFilter))
                ->orderBy('category')->orderBy('name')->get(),
            'foodCategories' => Food::query()->select('category')->distinct()->orderBy('category')->pluck('category'),
            'birds' => Bird::orderBy('name')->get(),
            'cages' => Cage::with('currentBirds:id,name,ring_number')->orderBy('name')->get(),
            'occurrences' => FeedingOccurrence::with(['program', 'item', 'food', 'birds', 'cages'])->whereBetween('scheduled_for', [$week->copy()->startOfDay(), $week->copy()->endOfWeek()])->orderBy('scheduled_for')->get(),
            'todayOccurrences' => FeedingOccurrence::with(['program', 'food', 'birds', 'cages'])->whereDate('scheduled_for', today())->orderBy('scheduled_for')->get(),
            'week' => $week,
            'selectedProgram' => $this->selectedProgramId
                ? FeedingProgram::with(['items.food', 'birds', 'cages'])->find($this->selectedProgramId)
                : null,
            'upcomingOccurrences' => $this->selectedProgramId
                ? FeedingOccurrence::with('food')
                    ->where('feeding_program_id', $this->selectedProgramId)
                    ->whereDate('scheduled_for', '>=', today())
                    ->orderBy('scheduled_for')
                    ->limit(10)
                    ->get()
                : collect(),
        ]);
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     */
    private function contextIds(array $ids, ?int $fallbackId): array
    {
        return collect($ids ?: ($fallbackId !== null ? [$fallbackId] : []))
            ->map(fn (int|string $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function resetProgramForm(): void
    {
        $this->reset(['editingProgramId', 'programName', 'intervalNumber', 'weekdays', 'endsOn', 'programNotes', 'selectedBirdIds', 'selectedCageIds', 'items']);
        $this->recurrenceType = 'weekly';
        $this->startsOn = Carbon::today()->toDateString();
        $this->resetValidation();
    }
}
