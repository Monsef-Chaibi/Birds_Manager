<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('cages')->update(['capacity' => 10]);

        Schema::table('cages', function (Blueprint $table) {
            $table->unsignedTinyInteger('capacity')->default(10)->change();
        });
    }

    public function down(): void
    {
        Schema::table('cages', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->default(10)->change();
        });
    }
};
