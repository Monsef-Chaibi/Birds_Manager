<?php

namespace App\Services;

use App\Models\FeedingOccurrence;
use App\Models\FeedingProgram;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FeedingOccurrenceGenerator
{
    public function generate(?CarbonImmutable $from = null, ?CarbonImmutable $until = null): int
    {
        $from ??= CarbonImmutable::today();
        $until ??= $from->addDays((int) config('feeding.planning_horizon_days', 30));
        $created = 0;

        FeedingProgram::query()
            ->where('status', 'active')
            ->whereDate('starts_on', '<=', $until)
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $from))
            ->with(['items', 'birds', 'cages'])
            ->each(function (FeedingProgram $program) use ($from, $until, &$created): void {
                foreach ($program->items as $item) {
                    foreach ($this->datesFor($program, $item->day_of_week, $from, $until) as $date) {
                        $scheduledFor = $date->startOfDay();
                        $occurrence = FeedingOccurrence::firstOrCreate([
                            'feeding_program_id' => $program->id,
                            'feeding_program_item_id' => $item->id,
                            'scheduled_for' => $scheduledFor,
                        ], [
                            'food_id' => $item->food_id,
                            'status' => 'pending',
                        ]);

                        if ($occurrence->wasRecentlyCreated) {
                            $occurrence->birds()->sync($program->birds->modelKeys());
                            $occurrence->cages()->sync($program->cages->modelKeys());
                            $created++;
                        }
                    }
                }
            });

        return $created;
    }

    private function datesFor(FeedingProgram $program, ?int $itemDay, CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        $start = CarbonImmutable::parse($program->starts_on)->max($from);
        $end = $program->ends_on ? CarbonImmutable::parse($program->ends_on)->min($until) : $until;
        $dates = collect();

        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $due = match ($program->recurrence_type) {
                'daily' => true,
                'weekly', 'weekdays' => $this->matchesWeekday($program, $itemDay, $date),
                'every_days' => $date->diffInDays(CarbonImmutable::parse($program->starts_on)) % max(1, (int) $program->interval_number) === 0,
                'every_weeks' => $date->diffInDays(CarbonImmutable::parse($program->starts_on)) % (7 * max(1, (int) $program->interval_number)) === 0,
                'every_months' => $date->isSameDay(CarbonImmutable::parse($program->starts_on)->addMonths($date->diffInMonths(CarbonImmutable::parse($program->starts_on)))),
                default => $itemDay === null || $date->dayOfWeekIso === $itemDay,
            };

            if ($due) {
                $dates->push($date);
            }
        }

        return $dates;
    }

    private function matchesWeekday(FeedingProgram $program, ?int $legacyItemDay, CarbonImmutable $date): bool
    {
        $weekdays = $program->weekdays ?? [];

        if ($weekdays === [] && $program->recurrence_type === 'weekly') {
            return $legacyItemDay === null || $date->dayOfWeekIso === $legacyItemDay;
        }

        return collect($weekdays)->contains(
            fn ($weekday): bool => (int) $weekday === $date->dayOfWeekIso,
        );
    }
}
