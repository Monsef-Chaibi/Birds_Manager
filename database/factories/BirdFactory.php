<?php

namespace Database\Factories;

use App\Models\Bird;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Bird>
 */
class BirdFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'ring_number' => 'R-'.Str::upper(Str::random(8)),
            'species' => 'Canary',
            'gender' => 'Unknown',
            'color_mutations' => 'Normal',
            'health_status' => 'Healthy',
        ];
    }

    public function male(): static
    {
        return $this->state(fn (): array => ['gender' => 'Male']);
    }

    public function female(): static
    {
        return $this->state(fn (): array => ['gender' => 'Female']);
    }
}
