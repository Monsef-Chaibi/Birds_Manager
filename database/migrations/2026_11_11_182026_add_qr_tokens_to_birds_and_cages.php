<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['birds', 'cages'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('qr_token', 64)->nullable()->unique();
                $table->timestamp('qr_revoked_at')->nullable()->index();
            });

            DB::table($tableName)->whereNull('qr_token')->orderBy('id')->eachById(function (object $record) use ($tableName): void {
                DB::table($tableName)->where('id', $record->id)->update(['qr_token' => Str::random(48)]);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['birds', 'cages'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropIndex(['qr_revoked_at']);
                $table->dropUnique(['qr_token']);
                $table->dropColumn(['qr_token', 'qr_revoked_at']);
            });
        }
    }
};
