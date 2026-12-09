<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\AdminUserManagement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

#[Layout('layouts.admin')]
class UserDetails extends AdminComponent
{
    #[Locked]
    public int $userId;

    public function mount(User $user): void
    {
        $this->userId = $user->getKey();
    }

    public function toggleStatus(AdminUserManagement $management): void
    {
        $user = User::query()->findOrFail($this->userId);
        $management->setActive($user, ! $user->is_active);
        $this->dispatch('admin-toast', type: 'success', message: __('Account status updated.'));
    }

    public function toggleAdministrator(AdminUserManagement $management): void
    {
        $user = User::query()->findOrFail($this->userId);
        $management->setAdministrator($user, ! $user->is_admin);
        $this->dispatch('admin-toast', type: 'success', message: __('Administrator access updated.'));
    }

    public function deleteAccount(AdminUserManagement $management): void
    {
        $user = User::query()->findOrFail($this->userId);
        $management->delete($user);

        session()->flash('admin-success', __('Account and owned records deleted.'));
        $this->redirectRoute('admin.users.index');
    }

    public function render(): View
    {
        $user = User::query()
            ->withCount(['birds', 'cages', 'breedingPairs', 'eggs'])
            ->withMax('browserTokens', 'last_used_at')
            ->findOrFail($this->userId);

        return view('livewire.admin.user-details', ['user' => $user]);
    }
}
