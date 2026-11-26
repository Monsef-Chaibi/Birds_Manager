<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('feeding_programs', 'feeding_time')) {
            Schema::table('feeding_programs', function (Blueprint $table): void {
                $table->dropColumn('feeding_time');
            });
        }

        if (Schema::hasColumn('feeding_program_items', 'feeding_time')) {
            Schema::table('feeding_program_items', function (Blueprint $table): void {
                $table->dropColumn('feeding_time');
            });
        }

        if (Schema::hasColumn('feeding_occurrences', 'scheduled_for')) {
            Schema::table('feeding_occurrences', function (Blueprint $table): void {
                $table->date('scheduled_for')->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('feeding_programs', function (Blueprint $table): void {
            $table->string('feeding_time')->default('morning');
        });

        Schema::table('feeding_program_items', function (Blueprint $table): void {
            $table->string('feeding_time')->default('morning');
        });

        Schema::table('feeding_occurrences', function (Blueprint $table): void {
            $table->dateTime('scheduled_for')->change();
        });
    }
};
