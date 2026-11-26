<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Bird;
use App\Models\Cage;
use App\Models\Egg;
use App\Models\FeedingOccurrence;
use App\Models\FeedingProgram;
use App\Models\Note;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = Carbon::today();
        if (! Schema::hasTable('birds')) {
            return view('dashboard', [
                'birdCount' => 0, 'cageCount' => 0, 'occupiedCages' => 0, 'availableCapacity' => 0,
                'todayActivities' => collect(), 'upcomingActivities' => collect(),
                'recentBirds' => collect(), 'recentNotes' => collect(), 'activityStats' => collect(),
                'feedingProgramCount' => 0, 'todayFeedingCount' => 0, 'todayFeedingOccurrences' => collect(),
                'upcomingHatchings' => collect(),
            ]);
        }

        $todayFeedingOccurrences = FeedingOccurrence::with(['program', 'item', 'food', 'birds', 'cages'])
            ->whereDate('scheduled_for', $today)
            ->orderBy('id')
            ->get();

        return view('dashboard', [
            'birdCount' => Bird::count(),
            'cageCount' => Cage::count(),
            'occupiedCages' => Cage::has('currentBirds')->count(),
            'availableCapacity' => Cage::get()->sum(fn (Cage $cage) => max(0, $cage->capacity - $cage->currentBirds()->count())),
            'todayActivities' => Activity::with(['birds', 'cages', 'bird', 'cage'])->whereDate('starts_at', $today)->orderBy('starts_at')->get(),
            'upcomingActivities' => Activity::with(['birds', 'cages', 'bird', 'cage'])->where('starts_at', '>', now())->where('status', 'Pending')->orderBy('starts_at')->limit(6)->get(),
            'upcomingHatchings' => Schema::hasTable('eggs')
                ? Egg::with(['cage', 'fatherBird', 'motherBird'])
                    ->where('status', 'Incubating')
                    ->whereDate('maximum_hatch_date', '>=', $today)
                    ->orderBy('estimated_hatch_date')
                    ->limit(6)
                    ->get()
                : collect(),
            'recentBirds' => Bird::with('currentCage')->latest()->limit(5)->get(),
            'recentNotes' => Note::with(['bird', 'cage'])->latest('recorded_at')->limit(5)->get(),
            'activityStats' => Activity::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'feedingProgramCount' => FeedingProgram::where('status', 'active')->count(),
            'todayFeedingCount' => $todayFeedingOccurrences->count(),
            'todayFeedingOccurrences' => $todayFeedingOccurrences,
        ]);
    }
}
