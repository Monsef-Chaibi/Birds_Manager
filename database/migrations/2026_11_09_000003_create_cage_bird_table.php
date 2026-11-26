<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cage_bird', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bird_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cage_id')->constrained()->cascadeOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('unassigned_at')->nullable();
            $table->timestamps();
            $table->index(['bird_id', 'unassigned_at']);
            $table->index(['cage_id', 'unassigned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cage_bird');
    }
};
