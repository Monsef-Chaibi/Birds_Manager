<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use App\Models\Bird;
use App\Models\BreedingPair;
use App\Models\Cage;
use App\Models\Egg;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class AdminDashboardMetrics
{
    /**
     * @return array<string, mixed>
     */
    public function overview(int $days): array
    {
        $today = Carbon::today();
        $start = $today->copy()->subDays($days - 1);
        $end = $today->copy()->endOfDay();
        $usersByDay = User::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');
        $birdsByDay = $this->allBirds()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $userTrend = collect(range(0, $days - 1))
            ->map(function (int $offset) use ($start, $usersByDay): array {
                $date = $start->copy()->addDays($offset);

                return [
                    'label' => $date->translatedFormat(app()->isLocale('ar') ? 'j M' : 'M j'),
                    'value' => (int) $usersByDay->get($date->toDateString(), 0),
                ];
            });
        $birdTrend = collect(range(0, $days - 1))
            ->map(function (int $offset) use ($start, $birdsByDay): array {
                $date = $start->copy()->addDays($offset);

                return [
                    'label' => $date->translatedFormat(app()->isLocale('ar') ? 'j M' : 'M j'),
                    'value' => (int) $birdsByDay->get($date->toDateString(), 0),
                ];
            });

        return [
            'totals' => [
                'users' => User::query()->count(),
                'active_users' => User::query()
                    ->where('is_active', true)
                    ->whereHas('browserTokens', fn (Builder $query) => $query
                        ->where('expires_at', '>', now())
                        ->where('last_used_at', '>=', now()->subDays(30)))
                    ->count(),
                'new_today' => User::query()->whereDate('created_at', $today)->count(),
                'new_week' => User::query()->where('created_at', '>=', $today->copy()->startOfWeek())->count(),
                'new_month' => User::query()->where('created_at', '>=', $today->copy()->startOfMonth())->count(),
                'birds' => $this->allBirds()->count(),
                'cages' => $this->allCages()->count(),
                'breeding_pairs' => $this->allBreedingPairs()->count(),
                'active_breeding_pairs' => $this->allBreedingPairs()->whereNull('ended_at')->count(),
                'eggs' => $this->allEggs()->count(),
                'chicks' => $this->allBirds()->where(function (Builder $query): void {
                    $query->whereNotNull('father_bird_id')->orWhereNotNull('mother_bird_id');
                })->count(),
                'qr_codes' => $this->allBirds()->whereNotNull('qr_token')->count()
                    + $this->allCages()->whereNotNull('qr_token')->count(),
            ],
            'userTrend' => $userTrend,
            'birdTrend' => $birdTrend,
            'species' => $this->allBirds()
                ->selectRaw("COALESCE(species, 'Unknown') as label, count(*) as total")
                ->groupBy('species')
                ->orderByDesc('total')
                ->get()
                ->map(fn (object $row): array => ['label' => $row->label, 'value' => (int) $row->total]),
            'gender' => $this->allBirds()
                ->selectRaw("COALESCE(gender, 'Unknown') as label, count(*) as total")
                ->groupBy('gender')
                ->orderByDesc('total')
                ->get()
                ->map(fn (object $row): array => ['label' => $row->label, 'value' => (int) $row->total]),
            'health' => $this->allBirds()
                ->selectRaw("COALESCE(health_status, 'Unknown') as label, count(*) as total")
                ->groupBy('health_status')
                ->orderByDesc('total')
                ->get()
                ->map(fn (object $row): array => ['label' => $row->label, 'value' => (int) $row->total]),
            'cageTypes' => $this->allCages()
                ->selectRaw("COALESCE(type, 'Unspecified') as label, count(*) as total")
                ->groupBy('type')
                ->orderByDesc('total')
                ->get()
                ->map(fn (object $row): array => ['label' => $row->label, 'value' => (int) $row->total]),
            'recentActivity' => AdminActivityLog::query()
                ->with('actor:id,name,email')
                ->latest('id')
                ->limit(8)
                ->get(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function totals(): array
    {
        return [
            'users' => User::query()->count(),
            'birds' => $this->allBirds()->count(),
            'cages' => $this->allCages()->count(),
            'breeding_pairs' => $this->allBreedingPairs()->count(),
            'eggs' => $this->allEggs()->count(),
        ];
    }

    private function allBirds(): Builder
    {
        return Bird::withoutGlobalScope('current_user');
    }

    private function allCages(): Builder
    {
        return Cage::withoutGlobalScope('current_user');
    }

    private function allBreedingPairs(): Builder
    {
        return BreedingPair::withoutGlobalScope('current_user');
    }

    private function allEggs(): Builder
    {
        return Egg::withoutGlobalScope('current_user');
    }
}
