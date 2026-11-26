<?php

namespace Database\Factories;

use App\Models\Bird;
use App\Models\Cage;
use App\Models\Egg;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Egg>
 */
class EggFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $incubationStart = today();

        return [
            'egg_number' => 'EGG-'.Str::upper((string) Str::ulid()),
            'cage_id' => Cage::factory(),
            'father_bird_id' => Bird::factory()->male(),
            'mother_bird_id' => Bird::factory()->female(),
            'species' => 'Canary',
            'laying_date' => $incubationStart,
            'incubation_start_date' => $incubationStart,
            'minimum_incubation_days' => 13,
            'maximum_incubation_days' => 14,
            'minimum_hatch_date' => $incubationStart->copy()->addDays(13),
            'estimated_hatch_date' => $incubationStart->copy()->addDays(14),
            'maximum_hatch_date' => $incubationStart->copy()->addDays(14),
            'status' => 'Incubating',
        ];
    }
}
