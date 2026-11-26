<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('incubation_settings', function (Blueprint $table) {
            $table->id();
            $table->string('species')->unique();
            $table->unsignedSmallInteger('minimum_days');
            $table->unsignedSmallInteger('maximum_days');
            $table->timestamps();
        });

        $now = now();
        DB::table('incubation_settings')->insert([
            ['species' => 'Canary', 'minimum_days' => 13, 'maximum_days' => 14, 'created_at' => $now, 'updated_at' => $now],
            ['species' => 'Gouldian Finch', 'minimum_days' => 14, 'maximum_days' => 16, 'created_at' => $now, 'updated_at' => $now],
            ['species' => 'Parakeet (Budgerigar)', 'minimum_days' => 18, 'maximum_days' => 21, 'created_at' => $now, 'updated_at' => $now],
            ['species' => 'Zebra Finch', 'minimum_days' => 12, 'maximum_days' => 15, 'created_at' => $now, 'updated_at' => $now],
            ['species' => 'Manon (Society/Bengalese Finch)', 'minimum_days' => 12, 'maximum_days' => 14, 'created_at' => $now, 'updated_at' => $now],
            ['species' => 'Molinae (Green-cheeked Conure)', 'minimum_days' => 23, 'maximum_days' => 25, 'created_at' => $now, 'updated_at' => $now],
            ['species' => 'Goldfinch Canary Hybrid', 'minimum_days' => 13, 'maximum_days' => 14, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incubation_settings');
    }
};
