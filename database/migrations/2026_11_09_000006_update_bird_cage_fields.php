<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('birds', function (Blueprint $table) {
            $table->renameColumn('identification_number', 'ring_number');
        });

        Schema::table('cage_bird', function (Blueprint $table) {
            $table->renameColumn('unassigned_at', 'removed_at');
        });

        Schema::table('cages', function (Blueprint $table) {
            $table->unique('name');
            $table->unsignedInteger('capacity')->default(100)->change();
        });
    }

    public function down(): void
    {
        Schema::table('cages', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->unsignedInteger('capacity')->default(1)->change();
        });
        Schema::table('cage_bird', function (Blueprint $table) {
            $table->renameColumn('removed_at', 'unassigned_at');
        });
        Schema::table('birds', function (Blueprint $table) {
            $table->renameColumn('ring_number', 'identification_number');
        });
    }
};
