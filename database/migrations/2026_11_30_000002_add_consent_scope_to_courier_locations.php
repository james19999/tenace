<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('courier_live_locations') && ! Schema::hasColumn('courier_live_locations', 'consent_scope_version')) {
            Schema::table('courier_live_locations', function (Blueprint $table): void {
                $table->unsignedSmallInteger('consent_scope_version')->default(1)->after('accuracy_meters');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('courier_live_locations') && Schema::hasColumn('courier_live_locations', 'consent_scope_version')) {
            Schema::table('courier_live_locations', fn (Blueprint $table) => $table->dropColumn('consent_scope_version'));
        }
    }
};
