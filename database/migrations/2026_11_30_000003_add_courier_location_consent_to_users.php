<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $hasEnabledAt = Schema::hasColumn('users', 'courier_location_sharing_enabled_at');
        $hasConsentVersion = Schema::hasColumn('users', 'courier_location_sharing_consent_version');

        if ($hasEnabledAt && $hasConsentVersion) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($hasEnabledAt, $hasConsentVersion): void {
            if (! $hasEnabledAt) {
                $table->timestamp('courier_location_sharing_enabled_at')->nullable();
            }
            if (! $hasConsentVersion) {
                $table->unsignedSmallInteger('courier_location_sharing_consent_version')->default(0);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $columns = array_values(array_filter([
            Schema::hasColumn('users', 'courier_location_sharing_enabled_at') ? 'courier_location_sharing_enabled_at' : null,
            Schema::hasColumn('users', 'courier_location_sharing_consent_version') ? 'courier_location_sharing_consent_version' : null,
        ]));
        if ($columns) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
