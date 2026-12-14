<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Un livreur peut transférer une commande même si le client n'a pas partagé sa position GPS.
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE courier_order_transfers MODIFY destination_latitude DECIMAL(10,7) NULL');
        DB::statement('ALTER TABLE courier_order_transfers MODIFY destination_longitude DECIMAL(10,7) NULL');
        DB::statement('ALTER TABLE courier_order_transfers MODIFY distance_meters INT UNSIGNED NULL');
    }

    public function down(): void
    {
    }
};
