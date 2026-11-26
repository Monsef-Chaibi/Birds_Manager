<?php

namespace Database\Factories;

use App\Models\IncubationSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncubationSetting>
 */
class IncubationSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'species' => fake()->unique()->words(2, true),
            'minimum_days' => 13,
            'maximum_days' => 14,
        ];
    }
}
