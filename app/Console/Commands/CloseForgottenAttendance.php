<?php

namespace App\Console\Commands;

use App\Services\AttendanceService;
use Illuminate\Console\Command;

class CloseForgottenAttendance extends Command
{
    protected $signature = 'attendance:close-forgotten';

    protected $description = 'Clôture à l’heure de fin, sans heures sup, les départs non pointés de la journée.';

    public function handle(AttendanceService $attendance): int
    {
        $closed = $attendance->closeForgotten($attendance->now());
        $this->info($closed.' journée(s) clôturée(s) automatiquement.');

        return self::SUCCESS;
    }
}
