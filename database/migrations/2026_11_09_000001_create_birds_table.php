<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('birds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('identification_number')->unique();
            $table->string('species');
            $table->string('gender')->nullable();
            $table->string('color_mutations')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->date('purchase_date')->nullable();
            $table->string('health_status')->default('Healthy');
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['species', 'gender']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('birds');
    }
};
