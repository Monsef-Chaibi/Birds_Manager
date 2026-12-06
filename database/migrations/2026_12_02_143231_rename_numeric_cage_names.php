<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (range(1, 12) as $number) {
            DB::table('cages')
                ->where('name', (string) $number)
                ->update(['name' => 'C-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT)]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (range(1, 12) as $number) {
            DB::table('cages')
                ->where('name', 'C-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT))
                ->update(['name' => (string) $number]);
        }
    }
};
