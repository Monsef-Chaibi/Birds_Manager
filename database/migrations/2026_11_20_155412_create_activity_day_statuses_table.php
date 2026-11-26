<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_day_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->date('activity_date');
            $table->string('status')->default('Pending');
            $table->timestamps();
            $table->unique(['activity_id', 'activity_date']);
        });

        DB::table('activities')
            ->whereNotNull('ends_at')
            ->orderBy('id')
            ->chunkById(100, function ($activities): void {
                foreach ($activities as $activity) {
                    $date = Carbon::parse($activity->starts_at)->startOfDay();
                    $lastDate = Carbon::parse($activity->ends_at)->startOfDay();

                    if ($date->isSameDay($lastDate)) {
                        continue;
                    }

                    while ($date->lessThanOrEqualTo($lastDate)) {
                        DB::table('activity_day_statuses')->insert([
                            'activity_id' => $activity->id,
                            'activity_date' => $date->toDateString(),
                            'status' => $activity->status,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $date->addDay();
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_day_statuses');
    }
};
