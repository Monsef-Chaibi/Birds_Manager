<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->dateTime('recorded_at');
            $table->string('category')->default('General');
            $table->foreignId('bird_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cage_id')->nullable()->constrained()->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['category', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
