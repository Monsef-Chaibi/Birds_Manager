<?php

namespace App\Http\Controllers;

use App\Models\FeedingOccurrence;
use Illuminate\Http\Request;

class FeedingController extends Controller
{
    public function events(Request $request)
    {
        return FeedingOccurrence::with(['food', 'item', 'birds', 'cages'])
            ->whereBetween('scheduled_for', [$request->date('start') ?? now()->startOfMonth()->toDateString(), $request->date('end') ?? now()->endOfMonth()->toDateString()])
            ->get()
            ->map(fn (FeedingOccurrence $occurrence) => [
                'id' => 'feeding-'.$occurrence->id,
                'title' => __('Feeding: :food', [
                    'food' => app()->isLocale('ar') && $occurrence->food?->name_ar
                        ? $occurrence->food->name_ar
                        : ($occurrence->food?->name ?? $occurrence->item?->food_name),
                ]),
                'start' => $occurrence->scheduled_for->toDateString(),
                'backgroundColor' => '#66BB6A',
                'borderColor' => '#66BB6A',
                'extendedProps' => [
                    'feeding' => true,
                    'status' => $occurrence->status,
                    'birds' => $occurrence->birds->pluck('name')->filter()->values(),
                    'cages' => $occurrence->cages->pluck('name')->values(),
                ],
            ]);
    }

    public function details(FeedingOccurrence $occurrence)
    {
        $occurrence->load(['program', 'food', 'item', 'birds', 'cages']);

        return view('feeding._details', compact('occurrence'));
    }
}
