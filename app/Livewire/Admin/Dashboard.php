<?php

namespace App\Livewire\Admin;

use App\Services\AdminDashboardMetrics;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;

#[Layout('layouts.admin')]
class Dashboard extends AdminComponent
{
    public int $days = 30;

    public function updatedDays(): void
    {
        $this->validate(['days' => ['required', Rule::in([7, 30, 90])]]);
    }

    public function render(AdminDashboardMetrics $metrics): View
    {
        if (! in_array($this->days, [7, 30, 90], true)) {
            $this->addError('days', __('Choose a supported chart range.'));
            $this->days = 30;
        }

        return view('livewire.admin.dashboard', [
            'overview' => $metrics->overview($this->days),
        ]);
    }
}
