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
        Schema::create('eggs', function (Blueprint $table) {
            $table->id();
            $table->string('egg_number')->unique();
            $table->foreignId('cage_id')->constrained()->restrictOnDelete();
            $table->foreignId('father_bird_id')->constrained('birds')->restrictOnDelete();
            $table->foreignId('mother_bird_id')->constrained('birds')->restrictOnDelete();
            $table->string('species');
            $table->date('laying_date');
            $table->date('incubation_start_date');
            $table->unsignedSmallInteger('minimum_incubation_days');
            $table->unsignedSmallInteger('maximum_incubation_days');
            $table->date('minimum_hatch_date');
            $table->date('estimated_hatch_date');
            $table->date('maximum_hatch_date');
            $table->string('status')->default('Incubating');
            $table->text('notes')->nullable();
            $table->foreignId('hatched_bird_id')->nullable()->unique()->constrained('birds')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'estimated_hatch_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eggs');
    }
};
