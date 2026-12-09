<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Users extends AdminComponent
{
    use WithPagination;

    public string $search = '';

    public string $status = 'all';

    public string $registeredFrom = '';

    public string $registeredUntil = '';

    public function updatingSearch(): void
    {
        $this->validateOnly('search');
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->validateOnly('status');
        $this->resetPage();
    }

    public function updatedRegisteredFrom(): void
    {
        $this->validateOnly('registeredFrom');
        $this->resetPage();
    }

    public function updatedRegisteredUntil(): void
    {
        $this->validateOnly('registeredUntil');
        $this->resetPage();
    }

    protected function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['all', 'active', 'inactive'])],
            'registeredFrom' => ['nullable', 'date'],
            'registeredUntil' => ['nullable', 'date'],
        ];
    }

    public function render(): View
    {
        $users = User::query()
            ->withCount(['birds', 'cages', 'breedingPairs', 'eggs'])
            ->withMax('browserTokens', 'last_used_at')
            ->when($this->search !== '', fn ($query) => $query->where(function ($query): void {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            }))
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($this->registeredFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->registeredFrom))
            ->when($this->registeredUntil !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->registeredUntil))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.admin.users', ['users' => $users]);
    }
}
