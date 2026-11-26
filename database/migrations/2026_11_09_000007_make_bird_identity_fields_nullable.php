<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('birds', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('ring_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('birds', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
            $table->string('ring_number')->nullable(false)->change();
        });
    }
};
