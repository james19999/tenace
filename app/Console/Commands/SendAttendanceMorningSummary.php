<?php

namespace App\Console\Commands;

use App\Models\AttendanceDay;
use App\Models\AttendanceLatePermission;
use App\Models\AttendanceLeave;
use App\Models\User;
use App\Notifications\AttendanceNotification;
use App\Services\AttendanceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendAttendanceMorningSummary extends Command
{
    protected $signature = 'attendance:morning-summary';

    protected $description = 'Envoie au DG le résumé de présence du matin (présents, retards, pas encore pointés).';

    public function handle(AttendanceService $attendance): int
    {
        $now = $attendance->now();
        if (! $attendance->settings()->enabled || ! $attendance->isWorkingDay($now)) {
            $this->info('Pointage désactivé ou jour non travaillé : rien à envoyer.');

            return self::SUCCESS;
        }

        $employees = $attendance->candidateUsers()->filter(fn (User $u) => $attendance->isSubject($u))->values();
        if ($employees->isEmpty()) {
            return self::SUCCESS;
        }

        $date = $now->toDateString();
        $days = AttendanceDay::query()->whereDate('work_date', $date)->whereIn('user_id', $employees->pluck('id'))->get()->keyBy('user_id');
        $onLeave = AttendanceLeave::query()->whereIn('user_id', $employees->pluck('id'))
            ->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->pluck('user_id')->flip();
        $permissions = AttendanceLatePermission::query()->where('status', 'approved')->whereDate('work_date', $date)
            ->get()->groupBy('user_id')->map(fn ($g) => $g->max('arrive_by'));
        $tolerance = $attendance->settings()->late_tolerance_minutes;

        $present = $late = $missing = $leave = $excused = [];
        foreach ($employees as $employee) {
            $day = $days->get($employee->id);
            if ($day?->check_in_at) {
                $present[] = $employee->name;
                if ($attendance->effectiveLateMinutes($day, $permissions->get($employee->id)) > $tolerance) {
                    $late[] = $employee->name;
                }
            } elseif ($onLeave->has($employee->id)) {
                $leave[] = $employee->name;
            } elseif ($permissions->has($employee->id)) {
                $excused[] = $employee->name.' (permission jusqu’à '.$permissions->get($employee->id).')';
            } else {
                $missing[] = $employee->name;
            }
        }

        $parts = [count($present).' présent'.(count($present) > 1 ? 's' : ''), count($late).' en retard', count($missing).' pas encore pointé'.(count($missing) > 1 ? 's' : '')];
        if ($leave) {
            $parts[] = count($leave).' en congé';
        }
        $message = implode(' · ', $parts).'.';
        if ($missing) {
            $message .= ' Pas encore pointés : '.$this->names($missing).'.';
        }
        if ($late) {
            $message .= ' En retard : '.$this->names($late).'.';
        }
        if ($excused) {
            $message .= ' Avec permission : '.$this->names($excused).'.';
        }

        $directors = User::query()->where('user_type', User::ROLE_ADMIN)->where('active', true)->get();
        Notification::send($directors, new AttendanceNotification(
            'Présence du matin · '.$now->format('H:i'),
            $message,
            route('attendance.admin', ['tab' => 'jour', 'date' => $date]),
            'groups',
            'morning_summary',
        ));
        $this->info($message);

        return self::SUCCESS;
    }

    private function names(array $names): string
    {
        $shown = array_slice($names, 0, 6);
        $rest = count($names) - count($shown);

        return implode(', ', $shown).($rest > 0 ? ' et '.$rest.' autre'.($rest > 1 ? 's' : '') : '');
    }
}
