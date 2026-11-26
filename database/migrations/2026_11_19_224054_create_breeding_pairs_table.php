<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('breeding_pairs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cage_id')->constrained()->restrictOnDelete();
            $table->foreignId('male_bird_id')->constrained('birds')->restrictOnDelete();
            $table->foreignId('female_bird_id')->constrained('birds')->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();
            $table->index(['cage_id', 'ended_at']);
            $table->index(['male_bird_id', 'ended_at']);
            $table->index(['female_bird_id', 'ended_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('breeding_pairs');
    }
};
