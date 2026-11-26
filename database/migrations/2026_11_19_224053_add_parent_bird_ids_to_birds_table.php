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
        Schema::table('birds', function (Blueprint $table) {
            $table->foreignId('father_bird_id')->nullable()->constrained('birds')->restrictOnDelete();
            $table->foreignId('mother_bird_id')->nullable()->constrained('birds')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('birds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('father_bird_id');
            $table->dropConstrainedForeignId('mother_bird_id');
        });
    }
};
