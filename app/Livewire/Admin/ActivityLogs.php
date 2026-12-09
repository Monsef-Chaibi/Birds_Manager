<?php

namespace App\Livewire\Admin;

use App\Models\AdminActivityLog as ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class ActivityLogs extends AdminComponent
{
    use WithPagination;

    public string $search = '';

    public string $event = '';

    public function updatedSearch(): void
    {
        $this->validateOnly('search');
        $this->resetPage();
    }

    public function updatedEvent(): void
    {
        $this->validateOnly('event');
        $this->resetPage();
    }

    protected function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', Rule::in([
                'user.registered',
                'user.status_changed',
                'user.role_changed',
                'user.deleted',
                'bird.created',
                'cage.created',
                'breeding_pair.created',
                'egg.created',
            ])],
        ];
    }

    public function render(): View
    {
        $logs = ActivityLog::query()
            ->with('actor:id,name,email')
            ->when($this->event !== '', fn (Builder $query) => $query->where('event', $this->event))
            ->when($this->search !== '', fn (Builder $query) => $query->where(function (Builder $query): void {
                $query->where('subject_label', 'like', '%'.$this->search.'%')
                    ->orWhere('event', 'like', '%'.$this->search.'%')
                    ->orWhereHas('actor', fn (Builder $actor) => $actor
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%'));
            }))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('livewire.admin.activity-logs', [
            'logs' => $logs,
            'eventOptions' => [
                'user.registered' => __('New user registered'),
                'user.status_changed' => __('Account status changed'),
                'user.role_changed' => __('Administrator access changed'),
                'user.deleted' => __('Account deleted'),
                'bird.created' => __('Bird added'),
                'cage.created' => __('Cage created'),
                'breeding_pair.created' => __('Breeding pair added'),
                'egg.created' => __('Egg recorded'),
            ],
            'search' => $this->search,
        ]);
    }
}
