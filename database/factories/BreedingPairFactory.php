<?php

namespace Database\Factories;

use App\Models\Bird;
use App\Models\BreedingPair;
use App\Models\Cage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BreedingPair>
 */
class BreedingPairFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cage_id' => Cage::factory(),
            'male_bird_id' => Bird::factory()->male(),
            'female_bird_id' => Bird::factory()->female(),
            'started_at' => now(),
            'ended_at' => null,
        ];
    }
}
