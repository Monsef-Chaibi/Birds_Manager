<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feeding_program_items', function (Blueprint $table) {
            $table->dropForeign(['food_id']);
            $table->foreign('food_id')->references('id')->on('foods')->nullOnDelete();
        });

        Schema::table('feeding_occurrences', function (Blueprint $table) {
            $table->dropForeign(['food_id']);
            $table->foreign('food_id')->references('id')->on('foods')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('feeding_program_items', function (Blueprint $table) {
            $table->dropForeign(['food_id']);
            $table->foreign('food_id')->references('id')->on('foods')->nullOnDelete();
        });

        Schema::table('feeding_occurrences', function (Blueprint $table) {
            $table->dropForeign(['food_id']);
            $table->foreign('food_id')->references('id')->on('foods')->nullOnDelete();
        });
    }
};
