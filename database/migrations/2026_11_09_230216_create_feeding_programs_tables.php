<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('category')->default('Other');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('feeding_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('recurrence_type')->default('weekly');
            $table->unsignedSmallInteger('interval_number')->nullable();
            $table->json('weekdays')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->index(['status', 'starts_on']);
        });

        Schema::create('feeding_program_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feeding_program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->string('food_name');
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->string('quantity')->nullable();
            $table->text('instructions')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['feeding_program_id', 'day_of_week']);
        });

        Schema::create('feeding_program_bird', function (Blueprint $table) {
            $table->foreignId('feeding_program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bird_id')->constrained()->cascadeOnDelete();
            $table->primary(['feeding_program_id', 'bird_id']);
        });

        Schema::create('feeding_program_cage', function (Blueprint $table) {
            $table->foreignId('feeding_program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cage_id')->constrained()->cascadeOnDelete();
            $table->primary(['feeding_program_id', 'cage_id']);
        });

        Schema::create('feeding_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feeding_program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feeding_program_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->date('scheduled_for');
            $table->string('status')->default('pending');
            $table->dateTime('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['feeding_program_id', 'feeding_program_item_id', 'scheduled_for'], 'feeding_occurrence_unique');
            $table->index(['scheduled_for', 'status']);
        });

        Schema::create('feeding_occurrence_bird', function (Blueprint $table) {
            $table->foreignId('feeding_occurrence_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bird_id')->constrained()->cascadeOnDelete();
            $table->primary(['feeding_occurrence_id', 'bird_id']);
        });

        Schema::create('feeding_occurrence_cage', function (Blueprint $table) {
            $table->foreignId('feeding_occurrence_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cage_id')->constrained()->cascadeOnDelete();
            $table->primary(['feeding_occurrence_id', 'cage_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feeding_occurrence_cage');
        Schema::dropIfExists('feeding_occurrence_bird');
        Schema::dropIfExists('feeding_occurrences');
        Schema::dropIfExists('feeding_program_cage');
        Schema::dropIfExists('feeding_program_bird');
        Schema::dropIfExists('feeding_program_items');
        Schema::dropIfExists('feeding_programs');
        Schema::dropIfExists('foods');
    }
};
