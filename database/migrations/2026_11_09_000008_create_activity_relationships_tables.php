<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_bird', function (Blueprint $table) {
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bird_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['activity_id', 'bird_id']);
        });

        Schema::create('activity_cage', function (Blueprint $table) {
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cage_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['activity_id', 'cage_id']);
        });

        DB::table('activities')->orderBy('id')->each(function (object $activity): void {
            if ($activity->bird_id) {
                DB::table('activity_bird')->insert([
                    'activity_id' => $activity->id,
                    'bird_id' => $activity->bird_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if ($activity->cage_id) {
                DB::table('activity_cage')->insert([
                    'activity_id' => $activity->id,
                    'cage_id' => $activity->cage_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_cage');
        Schema::dropIfExists('activity_bird');
    }
};
