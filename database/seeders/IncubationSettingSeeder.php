<?php

namespace Database\Seeders;

use App\Models\IncubationSetting;
use Illuminate\Database\Seeder;

class IncubationSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Canary' => [13, 14],
            'Gouldian Finch' => [14, 16],
            'Parakeet (Budgerigar)' => [18, 21],
            'Zebra Finch' => [12, 15],
            'Manon (Society/Bengalese Finch)' => [12, 14],
            'Molinae (Green-cheeked Conure)' => [23, 25],
            'Goldfinch Canary Hybrid' => [13, 14],
        ] as $species => [$minimumDays, $maximumDays]) {
            IncubationSetting::query()->firstOrCreate(
                ['species' => $species],
                ['minimum_days' => $minimumDays, 'maximum_days' => $maximumDays],
            );
        }
    }
}
