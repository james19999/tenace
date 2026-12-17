<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('year_end_reward_settings', 'unlock_next_salary')) {
            Schema::table('year_end_reward_settings', function (Blueprint $table): void {
                // When true, January salaries open at the mystery-box reveal instead of 1 January 00:00.
                $table->boolean('unlock_next_salary')->default(true)->after('practical_info');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('year_end_reward_settings', 'unlock_next_salary')) {
            Schema::table('year_end_reward_settings', fn (Blueprint $table) => $table->dropColumn('unlock_next_salary'));
        }
    }
};
