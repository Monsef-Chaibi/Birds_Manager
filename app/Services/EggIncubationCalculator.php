<?php

namespace App\Services;

use App\Models\IncubationSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class EggIncubationCalculator
{
    /**
     * @return array{
     *     minimum_incubation_days: int,
     *     maximum_incubation_days: int,
     *     minimum_hatch_date: string,
     *     estimated_hatch_date: string,
     *     maximum_hatch_date: string
     * }
     */
    public function calculate(string $species, string $incubationStartDate): array
    {
        $setting = IncubationSetting::query()
            ->where('species', $species)
            ->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [Auth::id() ?? 0])
            ->first();

        if (! $setting) {
            throw ValidationException::withMessages([
                'species' => __('Incubation settings are not configured for :species. Add them in Incubation Settings first.', [
                    'species' => $species,
                ]),
            ]);
        }

        $incubationStart = CarbonImmutable::parse($incubationStartDate);
        $minimumDays = $setting->minimum_days;
        $maximumDays = $setting->maximum_days;
        $estimatedDays = (int) round(($minimumDays + $maximumDays) / 2, 0, PHP_ROUND_HALF_UP);

        return [
            'minimum_incubation_days' => $minimumDays,
            'maximum_incubation_days' => $maximumDays,
            'minimum_hatch_date' => $incubationStart->addDays($minimumDays)->toDateString(),
            'estimated_hatch_date' => $incubationStart->addDays($estimatedDays)->toDateString(),
            'maximum_hatch_date' => $incubationStart->addDays($maximumDays)->toDateString(),
        ];
    }
}
