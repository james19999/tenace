<?php

namespace App\Services;

use App\Models\AttendanceAttempt;
use App\Models\AttendanceAwardWinner;
use App\Models\AttendanceDay;
use App\Models\AttendanceLatePermission;
use App\Models\AttendanceLeave;
use App\Models\AttendanceOpenSunday;
use App\Models\AttendanceSetting;
use App\Models\Orders\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AttendanceService
{
    /** Roles that clock in unless the DG switches it off in the employee file. */
    public const DEFAULT_ROLES = [
        User::ROLE_MANAGER,
        User::ROLE_SECRETARY,
        User::ROLE_ACCOUNTANT,
        User::ROLE_COMMERCIAL_MANAGER,
    ];

    /** Roles the DG may switch on. The DG and couriers never clock in. */
    public const OPTIONAL_ROLES = [
        User::ROLE_CALL_CENTER,
        User::ROLE_SALES,
        User::ROLE_CASHIER,
        User::ROLE_IT,
        User::ROLE_GRAPHIC_DESIGNER,
        User::ROLE_VIDEOGRAPHER,
    ];

    /** Roles allowed on the order-taking screens (product list, cart, place order). */
    public const ORDER_ROLES = [
        User::ROLE_MANAGER, User::ROLE_SECRETARY, User::ROLE_SALES, User::ROLE_CASHIER,
        User::ROLE_CALL_CENTER, User::ROLE_COMMERCIAL_MANAGER,
    ];

    public const TIMEZONE = 'Africa/Lome';

    private ?AttendanceSetting $settings = null;

    public function settings(): AttendanceSetting
    {
        return $this->settings ??= AttendanceSetting::current();
    }

    public function now(): Carbon
    {
        return Carbon::now(self::TIMEZONE);
    }

    public function isSubject(User $user): bool
    {
        if (! $user->active || in_array($user->user_type, [User::ROLE_ADMIN, User::ROLE_LIVREUR], true)) {
            return false;
        }

        $override = $user->employeeProfile?->attendance_required;
        if ($override !== null) {
            return $override && in_array($user->user_type, [...self::DEFAULT_ROLES, ...self::OPTIONAL_ROLES], true);
        }

        return in_array($user->user_type, self::DEFAULT_ROLES, true);
    }

    public function canTakeOrders(User $user): bool
    {
        return in_array($user->user_type, self::ORDER_ROLES, true);
    }

    /** Monday to Saturday, plus the Sundays the DG opens. */
    public function isWorkingDay(Carbon $date): bool
    {
        return ! $date->isSunday()
            || AttendanceOpenSunday::query()->whereDate('work_date', $date->toDateString())->exists();
    }

    public function isOnLeave(User $user, Carbon $date): bool
    {
        return AttendanceLeave::query()->where('user_id', $user->id)
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->whereDate('ends_on', '>=', $date->toDateString())->exists();
    }

    public function approvedPermission(User $user, Carbon $date): ?AttendanceLatePermission
    {
        return AttendanceLatePermission::query()->where('user_id', $user->id)->where('status', 'approved')
            ->whereDate('work_date', $date->toDateString())->orderByDesc('arrive_by')->first();
    }

    public function workdayMinutes(): int
    {
        $s = $this->settings();
        $base = Carbon::today(self::TIMEZONE);

        return max(1, (int) $this->at($base, $s->work_start)->diffInMinutes($this->at($base, $s->work_end)));
    }

    /** Late minutes once an approved permission is taken into account. */
    public function effectiveLateMinutes(AttendanceDay $day, ?string $arriveBy): int
    {
        if (! $day->check_in_at) {
            return 0;
        }
        if ($arriveBy === null) {
            return (int) $day->late_minutes;
        }

        $checkIn = $day->check_in_at->copy()->setTimezone(self::TIMEZONE);
        $limit = $this->at(Carbon::parse($day->work_date->toDateString(), self::TIMEZONE), $arriveBy);

        return $checkIn->gt($limit) ? min((int) $day->late_minutes, (int) $limit->diffInMinutes($checkIn)) : 0;
    }

    public function at(Carbon $date, string $hhmm): Carbon
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return $date->copy()->setTimezone(self::TIMEZONE)->setTime($h, $m);
    }

    /** True when the employee must clock in before using the app right now. */
    public function mustCheckIn(User $user): bool
    {
        // Cheap role check first so the DG, couriers and partners never hit the database here.
        if (! $user->active || ! in_array($user->user_type, [...self::DEFAULT_ROLES, ...self::OPTIONAL_ROLES], true)) {
            return false;
        }
        if (! $this->settings()->enabled || ! $this->isSubject($user)) {
            return false;
        }

        $now = $this->now();
        if (! $this->isWorkingDay($now) || $now->gte($this->at($now, $this->settings()->work_end)) || $this->isOnLeave($user, $now)) {
            return false;
        }

        return ! $this->today($user)?->check_in_at;
    }

    public function today(User $user): ?AttendanceDay
    {
        return AttendanceDay::query()->where('user_id', $user->id)
            ->whereDate('work_date', $this->now()->toDateString())->first();
    }

    public function distanceMeters(float $lat, float $lng): int
    {
        $s = $this->settings();
        $r = 6371000;
        $dLat = deg2rad($lat - $s->workplace_latitude);
        $dLng = deg2rad($lng - $s->workplace_longitude);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($s->workplace_latitude)) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;

        return (int) round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    public function isMobile(?string $userAgent): bool
    {
        return (bool) preg_match('/Android|iPhone|iPod|iPad|Mobile|Mobi/i', (string) $userAgent);
    }

    /**
     * Checks a position. Returns [result, distance] where result is
     * accepted, not_mobile, low_accuracy or too_far.
     */
    public function evaluate(Request $request, float $lat, float $lng, int $accuracy): array
    {
        $distance = $this->distanceMeters($lat, $lng);
        if (! $this->isMobile($request->userAgent())) {
            return ['not_mobile', $distance];
        }
        if ($accuracy > $this->settings()->max_accuracy_meters) {
            return ['low_accuracy', $distance];
        }
        if ($distance > $this->settings()->radius_meters) {
            return ['too_far', $distance];
        }

        return ['accepted', $distance];
    }

    public function logAttempt(User $user, Request $request, string $kind, string $result, ?float $lat, ?float $lng, ?int $accuracy, ?int $distance): AttendanceAttempt
    {
        return AttendanceAttempt::query()->create([
            'user_id' => $user->id,
            'work_date' => $this->now()->toDateString(),
            'kind' => $kind,
            'result' => $result,
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy' => $accuracy,
            'distance' => $distance,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }

    public function recordCheckIn(User $user, float $lat, float $lng, int $accuracy, int $distance): AttendanceDay
    {
        $now = $this->now();
        $start = $this->at($now, $this->settings()->work_start);

        $day = AttendanceDay::query()->firstOrNew(['user_id' => $user->id, 'work_date' => $now->toDateString()]);
        if ($day->check_in_at) {
            return $day;
        }

        $day->fill([
            'check_in_at' => $now->copy()->utc(),
            'check_in_latitude' => $lat,
            'check_in_longitude' => $lng,
            'check_in_accuracy' => $accuracy,
            'check_in_distance' => $distance,
            'late_minutes' => $now->gt($start) ? min(65535, (int) $start->diffInMinutes($now)) : 0,
        ])->save();

        return $day;
    }

    public function recordCheckOut(AttendanceDay $day, float $lat, float $lng, int $accuracy, int $distance): AttendanceDay
    {
        $now = $this->now();
        $end = $this->at($now, $this->settings()->work_end);

        $day->fill([
            'check_out_at' => $now->copy()->utc(),
            'check_out_latitude' => $lat,
            'check_out_longitude' => $lng,
            'check_out_accuracy' => $accuracy,
            'check_out_distance' => $distance,
            'check_out_auto' => false,
            'overtime_minutes' => $overtime = ($now->gt($end) ? min(65535, (int) $end->diffInMinutes($now)) : 0),
            'overtime_status' => $overtime > 0 ? 'pending' : null,
            'overtime_approved_minutes' => 0,
        ])->save();

        return $day;
    }

    /** Closes every open day before or on $date at the end of the workday, without overtime. */
    public function closeForgotten(Carbon $date): int
    {
        $closed = 0;
        AttendanceDay::query()->whereNotNull('check_in_at')->whereNull('check_out_at')
            ->whereDate('work_date', '<=', $date->toDateString())
            ->each(function (AttendanceDay $day) use (&$closed): void {
                $end = $this->at(Carbon::parse($day->work_date->toDateString(), self::TIMEZONE), $this->settings()->work_end);
                $checkIn = $day->check_in_at->copy()->setTimezone(self::TIMEZONE);
                $day->forceFill([
                    'check_out_at' => ($checkIn->gt($end) ? $checkIn : $end)->copy()->utc(),
                    'check_out_auto' => true,
                    'overtime_minutes' => 0,
                    'overtime_status' => null,
                    'overtime_approved_minutes' => 0,
                ])->save();
                $closed++;
            });

        return $closed;
    }

    /** Orders the employee created since $since, to check the order-mode visit was used. */
    public function ordersCreatedSince(User $user, Carbon $since): int
    {
        return Order::query()->where('created_user', $user->id)->where('created_at', '>=', $since->copy()->utc())->count();
    }

    public function monthlySalary(User $user, Carbon $month): int
    {
        $profile = $user->employeeProfile;
        if (! $profile?->monthly_salary || ! $profile->salary_effective_from) {
            return 0;
        }

        return $profile->salary_effective_from->copy()->startOfMonth()->lte($month->copy()->startOfMonth())
            ? (int) $profile->monthly_salary : 0;
    }

    /**
     * Presence figures and pay adjustments for each employee for the month.
     *
     * @param  Collection<int, User>  $users  (employeeProfile loaded)
     * @return array<int, array<string, mixed>> keyed by user id
     */
    public function monthSummaries(Collection $users, Carbon $month): array
    {
        $s = $this->settings();
        $monthStart = Carbon::parse($month->format('Y-m-01'), self::TIMEZONE)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->startOfDay();
        $now = $this->now();
        // Today only counts once the workday is over.
        $lastCounted = $now->gte($this->at($now, $s->work_end)) ? $now->copy()->startOfDay() : $now->copy()->subDay()->startOfDay();
        $rangeEnd = $monthEnd->lt($lastCounted) ? $monthEnd : $lastCounted;

        $subjects = $users->filter(fn (User $u) => $this->isSubject($u))->keyBy('id');
        $ids = $subjects->keys()->all();
        $days = AttendanceDay::query()->whereIn('user_id', $ids ?: [0])
            ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])->get()
            ->groupBy('user_id')->map(fn ($rows) => $rows->keyBy(fn (AttendanceDay $d) => $d->work_date->toDateString()));
        $leaves = AttendanceLeave::query()->whereIn('user_id', $ids ?: [0])
            ->whereDate('starts_on', '<=', $monthEnd->toDateString())->whereDate('ends_on', '>=', $monthStart->toDateString())
            ->get()->groupBy('user_id');
        $permissions = AttendanceLatePermission::query()->whereIn('user_id', $ids ?: [0])->where('status', 'approved')
            ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])->get()
            ->groupBy('user_id')->map(fn ($rows) => $rows->groupBy(fn ($p) => $p->work_date->toDateString())->map(fn ($g) => $g->max('arrive_by')));
        $openSundays = AttendanceOpenSunday::query()->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()->map(fn ($d) => $d->work_date->toDateString())->flip();
        $prizes = AttendanceAwardWinner::query()->whereIn('user_id', $ids ?: [0])
            ->whereHas('award', fn ($q) => $q->whereDate('month', $monthStart->toDateString()))
            ->get()->keyBy('user_id');

        $workdayMinutes = $this->workdayMinutes();
        $result = [];
        foreach ($users as $user) {
            $row = [
                'subject' => $subjects->has($user->id),
                'salary' => $this->monthlySalary($user, $monthStart),
                'hourly_rate' => 0.0,
                'working_days' => 0, 'present_days' => 0, 'leave_days' => 0, 'absent_days' => 0,
                'late_days' => 0, 'late_minutes' => 0, 'late_charged_minutes' => 0,
                'overtime_pending_minutes' => 0, 'overtime_approved_minutes' => 0,
                'late_deduction' => 0, 'absence_deduction' => 0, 'overtime_amount' => 0,
                'prize_amount' => 0, 'adjustment' => 0,
            ];
            if (! $row['subject']) {
                $result[$user->id] = $row;
                continue;
            }

            $from = $monthStart->copy();
            foreach (array_filter([$s->enabled_since, $user->employeeProfile?->hired_on]) as $floor) {
                $floor = Carbon::parse($floor->toDateString(), self::TIMEZONE);
                if ($floor->gt($from)) {
                    $from = $floor;
                }
            }
            $userDays = $days->get($user->id, collect());
            $userLeaves = $leaves->get($user->id, collect());
            $userPermissions = $permissions->get($user->id, collect());

            if ($s->enabled_since) {
                for ($date = $from->copy(); $date->lte($rangeEnd); $date->addDay()) {
                    $key = $date->toDateString();
                    if ($date->isSunday() && ! $openSundays->has($key)) {
                        continue;
                    }
                    $row['working_days']++;
                    $day = $userDays->get($key);
                    if ($day?->check_in_at) {
                        $row['present_days']++;
                        $late = $this->effectiveLateMinutes($day, $userPermissions->get($key));
                        $row['late_minutes'] += $late;
                        if ($late > $s->late_tolerance_minutes) {
                            $row['late_days']++;
                            $row['late_charged_minutes'] += $late;
                        }
                        continue;
                    }
                    $onLeave = $userLeaves->contains(fn (AttendanceLeave $l) => $l->starts_on->toDateString() <= $key && $l->ends_on->toDateString() >= $key);
                    $onLeave ? $row['leave_days']++ : $row['absent_days']++;
                }
            }

            foreach ($userDays as $day) {
                if ($day->overtime_status === 'pending') {
                    $row['overtime_pending_minutes'] += (int) $day->overtime_minutes;
                } elseif ($day->overtime_status === 'approved') {
                    $row['overtime_approved_minutes'] += (int) $day->overtime_approved_minutes;
                }
            }

            $hourly = $row['salary'] > 0 ? $row['salary'] / max(1, $s->working_days_per_month * $workdayMinutes / 60) : 0.0;
            $row['hourly_rate'] = $hourly;
            $row['late_deduction'] = (int) round($row['late_charged_minutes'] / 60 * $hourly);
            $row['absence_deduction'] = (int) round($row['absent_days'] * $workdayMinutes / 60 * $hourly);
            $row['overtime_amount'] = (int) round($row['overtime_approved_minutes'] / 60 * $hourly / max(1, $s->overtime_divisor));
            $row['prize_amount'] = (int) ($prizes->get($user->id)?->share_amount ?? 0);
            $row['adjustment'] = $row['overtime_amount'] + $row['prize_amount'] - $row['late_deduction'] - $row['absence_deduction'];
            $result[$user->id] = $row;
        }

        return $result;
    }

    /** Subjects ranked by fewest absences, then fewest late minutes. Ties share first place. */
    public function ranking(Collection $users, Carbon $month): Collection
    {
        $summaries = $this->monthSummaries($users, $month);

        $ranked = $users->filter(fn (User $u) => ($summaries[$u->id]['subject'] ?? false) && $summaries[$u->id]['working_days'] > 0)
            ->map(fn (User $u) => ['user' => $u] + $summaries[$u->id])
            ->sort(fn (array $a, array $b) => [$a['absent_days'], $a['late_minutes'], $a['user']->name] <=> [$b['absent_days'], $b['late_minutes'], $b['user']->name])
            ->values();

        $first = $ranked->first();

        return $ranked->map(fn (array $row) => $row + [
            'is_best' => $first !== null && $row['absent_days'] === $first['absent_days'] && $row['late_minutes'] === $first['late_minutes'],
        ]);
    }

    /** @return Collection<int, User> active employees in the clocking roles, profile loaded */
    public function candidateUsers(): Collection
    {
        return User::query()->where('active', true)
            ->whereIn('user_type', [...self::DEFAULT_ROLES, ...self::OPTIONAL_ROLES])
            ->with('employeeProfile')->orderBy('name')->get();
    }

    /** Tells the DG, in the app, that something waits for validation. */
    public function notifyDirectors(string $title, string $message, string $icon = 'task_alt'): void
    {
        $directors = User::query()->where('user_type', User::ROLE_ADMIN)->where('active', true)->get();
        if ($directors->isEmpty()) {
            return;
        }

        \Illuminate\Support\Facades\Notification::send($directors, new \App\Notifications\AttendanceNotification(
            $title,
            $message,
            route('attendance.admin', ['tab' => 'valider']),
            $icon,
            'to_validate',
        ));
    }
}
