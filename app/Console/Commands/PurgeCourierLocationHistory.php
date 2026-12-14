<?php

namespace App\Console\Commands;

use App\Models\CourierLocationPoint;
use Illuminate\Console\Command;

class PurgeCourierLocationHistory extends Command
{
    protected $signature = 'couriers:purge-location-history';

    protected $description = 'Efface les trajets des livreurs des jours précédents (réinitialisation quotidienne).';

    public function handle(): int
    {
        $deleted = CourierLocationPoint::query()
            ->where('recorded_at', '<', now('Africa/Lome')->startOfDay()->utc())
            ->delete();

        $this->info($deleted.' point(s) de trajet effacé(s).');

        return self::SUCCESS;
    }
}
