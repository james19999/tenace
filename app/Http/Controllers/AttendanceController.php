<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireAttendanceCheckIn;
use App\Models\AttendanceAttempt;
use App\Models\AttendanceAwardWinner;
use App\Models\AttendanceDay;
use App\Models\AttendanceLatePermission;
use App\Models\AttendanceLeave;
use App\Models\AttendanceMonthlyAward;
use App\Models\AttendanceOpenSunday;
use App\Models\FinanceAuditEvent;
use App\Models\Orders\Order;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    private const REFUSAL_MESSAGES = [
        'not_mobile' => 'Le pointage se fait uniquement depuis ton téléphone. Ouvre l’application sur ton téléphone pour pointer.',
        'low_accuracy' => 'Ta position est trop imprécise (± :accuracy m). Active le GPS en mode précis, sors près d’une fenêtre puis réessaie.',
        'too_far' => 'Pointage refusé : tu es à :distance du lieu de travail. Tu dois être au boulot (rayon de :radius m) pour pointer.',
    ];

    public function __construct(private AttendanceService $attendance)
    {
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $settings = $this->attendance->settings();
        if (! $settings->enabled || ! $this->attendance->isSubject($user)) {
            return redirect($user->homeUrl());
        }

        $today = $this->attendance->today($user);
        $orderMode = $request->session()->get(RequireAttendanceCheckIn::ORDER_MODE_SESSION_KEY);
        $orderModeActive = is_array($orderMode) && ($orderMode['date'] ?? null) === $this->attendance->now()->toDateString();

        return view('attendance.check-in', [
            'settings' => $settings,
            'today' => $today,
            'mustCheckIn' => $this->attendance->mustCheckIn($user),
            'isWorkingDay' => $this->attendance->isWorkingDay($this->attendance->now()),
            'canTakeOrders' => $this->attendance->canTakeOrders($user),
            'orderModeActive' => $orderModeActive,
            'orderModeOrders' => $orderModeActive ? $this->attendance->ordersCreatedSince($user, Carbon::parse($orderMode['started_at'])) : 0,
            'homeUrl' => $user->homeUrl(),
            'permissions' => AttendanceLatePermission::query()->where('user_id', $user->id)
                ->whereDate('work_date', '>=', $this->attendance->now()->toDateString())
                ->orderBy('work_date')->get(),
        ]);
    }

    public function requestPermission(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->attendance->settings()->enabled && $this->attendance->isSubject($user), 403);
        $s = $this->attendance->settings();
        $today = $this->attendance->now()->startOfDay();
        $data = $request->validate([
            'work_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today->toDateString(), 'before_or_equal:'.$today->copy()->addDays(30)->toDateString()],
            'arrive_by' => ['required', 'date_format:H:i', 'after:'.$s->work_start, 'before:'.$s->work_end],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [], ['work_date' => 'jour', 'arrive_by' => 'heure d’arrivée', 'reason' => 'motif']);

        $exists = AttendanceLatePermission::query()->where('user_id', $user->id)
            ->whereDate('work_date', $data['work_date'])->whereIn('status', ['pending', 'approved'])->exists();
        if ($exists) {
            throw ValidationException::withMessages(['work_date' => 'Tu as déjà une demande de permission pour ce jour.']);
        }

        AttendanceLatePermission::query()->create($data + ['user_id' => $user->id, 'status' => 'pending']);
        $this->attendance->notifyDirectors(
            'Permission de retard à valider',
            $user->name.' demande à arriver au plus tard à '.$data['arrive_by'].' le '
                .Carbon::parse($data['work_date'])->format('d/m/Y').' : « '.\Illuminate\Support\Str::limit($data['reason'], 120).' ».',
            'schedule',
        );

        return back()->with('attendance_notice', 'Demande de permission envoyée au DG. Tant qu’elle n’est pas acceptée, un retard reste compté.');
    }

    public function checkIn(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->attendance->settings()->enabled && $this->attendance->isSubject($user), 403);
        [$lat, $lng, $accuracy] = $this->position($request);

        $today = $this->attendance->today($user);
        if ($today?->check_in_at) {
            return response()->json(['ok' => true, 'message' => 'Arrivée déjà pointée à '.$this->time($today->check_in_at).'.', 'redirect' => $user->homeUrl()]);
        }
        if (! $this->attendance->mustCheckIn($user)) {
            return response()->json(['ok' => false, 'message' => 'Le pointage d’arrivée n’est pas ouvert à cette heure-ci.'], 422);
        }

        [$result, $distance] = $this->attendance->evaluate($request, $lat, $lng, $accuracy);
        $this->attendance->logAttempt($user, $request, 'check_in', $result, $lat, $lng, $accuracy, $distance);
        if ($result !== 'accepted') {
            return $this->refused($result, $distance, $accuracy, $user);
        }

        $day = $this->attendance->recordCheckIn($user, $lat, $lng, $accuracy, $distance);
        $request->session()->forget(RequireAttendanceCheckIn::ORDER_MODE_SESSION_KEY);
        $message = 'Arrivée pointée à '.$this->time($day->check_in_at).'.';
        if ($day->late_minutes > 0) {
            $message .= ' Retard : '.$this->duration($day->late_minutes).'.';
        }

        return response()->json(['ok' => true, 'message' => $message, 'redirect' => $user->homeUrl()]);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->attendance->settings()->enabled && $this->attendance->isSubject($user), 403);
        [$lat, $lng, $accuracy] = $this->position($request);

        $today = $this->attendance->today($user);
        if (! $today?->check_in_at) {
            return response()->json(['ok' => false, 'message' => 'Tu n’as pas encore pointé ton arrivée aujourd’hui.'], 422);
        }
        if ($today->check_out_at) {
            return response()->json(['ok' => true, 'message' => 'Départ déjà pointé à '.$this->time($today->check_out_at).'.']);
        }

        [$result, $distance] = $this->attendance->evaluate($request, $lat, $lng, $accuracy);
        $this->attendance->logAttempt($user, $request, 'check_out', $result, $lat, $lng, $accuracy, $distance);
        if ($result !== 'accepted') {
            return $this->refused($result, $distance, $accuracy, $user, false);
        }

        $day = $this->attendance->recordCheckOut($today, $lat, $lng, $accuracy, $distance);
        $message = 'Départ pointé à '.$this->time($day->check_out_at).'.';
        if ($day->overtime_minutes > 0) {
            $message .= ' '.$this->duration($day->overtime_minutes).' après l’heure de fin, en attente de validation par le DG.';
            $this->attendance->notifyDirectors(
                'Heures supplémentaires à valider',
                $user->name.' a pointé son départ à '.$this->time($day->check_out_at).', soit '
                    .$this->duration($day->overtime_minutes).' après '.$this->attendance->settings()->work_end.'.',
                'more_time',
            );
        }

        return response()->json(['ok' => true, 'message' => $message]);
    }

    public function startOrderMode(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->attendance->mustCheckIn($user) && $this->attendance->canTakeOrders($user), 403);
        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $lat = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $lng = isset($data['longitude']) ? (float) $data['longitude'] : null;
        $distance = $lat !== null && $lng !== null ? $this->attendance->distanceMeters($lat, $lng) : null;

        $this->attendance->logAttempt($user, $request, 'order_mode', 'order_mode', $lat, $lng, isset($data['accuracy']) ? (int) $data['accuracy'] : null, $distance);
        $request->session()->put(RequireAttendanceCheckIn::ORDER_MODE_SESSION_KEY, [
            'date' => $this->attendance->now()->toDateString(),
            'started_at' => now()->toIso8601String(),
        ]);

        return redirect()->route('product')->with('attendance_notice', 'Mode commande activé : tu peux uniquement enregistrer des commandes.');
    }

    public function stopOrderMode(Request $request): RedirectResponse
    {
        $request->session()->forget(RequireAttendanceCheckIn::ORDER_MODE_SESSION_KEY);

        return redirect()->route('attendance.check-in');
    }

    public function adminIndex(Request $request): View
    {
        $date = rescue(fn () => Carbon::createFromFormat('Y-m-d', (string) $request->query('date'), AttendanceService::TIMEZONE)->startOfDay(), null, false)
            ?? $this->attendance->now()->startOfDay();

        $month = rescue(fn () => Carbon::createFromFormat('Y-m', (string) $request->query('month'), AttendanceService::TIMEZONE)->startOfMonth(), null, false)
            ?? $date->copy()->startOfMonth();
        if ($month->gt($this->attendance->now())) {
            $month = $this->attendance->now()->startOfMonth();
        }

        $employees = $this->attendance->candidateUsers()
            ->filter(fn (User $user) => $this->attendance->isSubject($user))->values();
        $ranking = $this->attendance->ranking($employees, $month);
        $summaries = $this->attendance->monthSummaries($employees, $month);
        $award = AttendanceMonthlyAward::query()->with('winners.user:id,name')->whereDate('month', $month->toDateString())->first();
        $permissionsByUser = AttendanceLatePermission::query()->where('status', 'approved')
            ->whereDate('work_date', $date->toDateString())->get()->groupBy('user_id')->map(fn ($g) => $g->max('arrive_by'));
        $leaveUsers = AttendanceLeave::query()->whereDate('starts_on', '<=', $date->toDateString())
            ->whereDate('ends_on', '>=', $date->toDateString())->pluck('user_id')->flip();

        $days = AttendanceDay::query()->whereDate('work_date', $date->toDateString())
            ->whereIn('user_id', $employees->pluck('id'))->get()->keyBy('user_id');

        $attempts = AttendanceAttempt::query()->with('user:id,name')->whereDate('work_date', $date->toDateString())
            ->where('result', '!=', 'accepted')->orderByDesc('created_at')->get();

        $orderModeOrders = $attempts->where('kind', 'order_mode')->mapWithKeys(fn (AttendanceAttempt $attempt) => [
            $attempt->id => Order::query()->where('created_user', $attempt->user_id)
                ->where('created_at', '>=', $attempt->created_at)
                ->where('created_at', '<', $date->copy()->addDay()->utc())->count(),
        ]);

        return view('attendance.admin', [
            'settings' => $this->attendance->settings(),
            'date' => $date,
            'employees' => $employees,
            'days' => $days,
            'attempts' => $attempts,
            'orderModeOrders' => $orderModeOrders,
            'isWorkingDay' => $this->attendance->isWorkingDay($date),
            'optionalRoles' => AttendanceService::OPTIONAL_ROLES,
            'month' => $month,
            'ranking' => $ranking,
            'summaries' => $summaries,
            'award' => $award,
            'permissionsByUser' => $permissionsByUser,
            'leaveUsers' => $leaveUsers,
            'pendingOvertime' => AttendanceDay::query()->with('user:id,name')->where('overtime_status', 'pending')
                ->orderBy('work_date')->get(),
            'pendingPermissions' => AttendanceLatePermission::query()->with('user:id,name')->where('status', 'pending')
                ->orderBy('work_date')->get(),
            'leaves' => AttendanceLeave::query()->with('user:id,name')
                ->whereDate('ends_on', '>=', $this->attendance->now()->subDays(31)->toDateString())->orderByDesc('starts_on')->get(),
            'openSundays' => AttendanceOpenSunday::query()
                ->whereDate('work_date', '>=', $this->attendance->now()->subDays(31)->toDateString())->orderByDesc('work_date')->get(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = $this->attendance->settings();
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'workplace_latitude' => ['required', 'numeric', 'between:-90,90'],
            'workplace_longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:30', 'max:5000'],
            'max_accuracy_meters' => ['required', 'integer', 'min:10', 'max:1000'],
            'work_start' => ['required', 'date_format:H:i'],
            'work_end' => ['required', 'date_format:H:i', 'after:work_start'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'overtime_divisor' => ['required', 'integer', 'min:1', 'max:10'],
            'working_days_per_month' => ['required', 'integer', 'min:20', 'max:31'],
        ]);
        $data['enabled'] = $request->boolean('enabled');
        $data['updated_by'] = $request->user()->id;
        if ($data['enabled'] && ! $settings->enabled) {
            // Absences and lateness count from the day the DG switches it on.
            $data['enabled_since'] = $this->attendance->now()->toDateString();
        }

        $before = $settings->only(array_keys($data));
        $settings->update($data);

        FinanceAuditEvent::query()->create([
            'subject_type' => 'AttendanceSetting',
            'subject_id' => $settings->id,
            'action' => 'attendance_settings_updated',
            'before_values' => $before,
            'after_values' => $settings->only(array_keys($data)),
            'reason' => 'Réglages du pointage',
            'user_id' => $request->user()->id,
            'created_at' => now(),
        ]);

        return redirect()->route('attendance.admin', ['tab' => 'reglages'])->with('success', 'Réglages du pointage enregistrés.');
    }

    public function decideOvertime(Request $request, AttendanceDay $day): RedirectResponse
    {
        abort_unless($day->overtime_status === 'pending', 422, 'Ces heures ont déjà été traitées.');
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'minutes' => ['nullable', 'integer', 'min:1', 'max:'.max(1, (int) $day->overtime_minutes)],
        ]);
        $approve = $data['decision'] === 'approve';
        $day->forceFill([
            'overtime_status' => $approve ? 'approved' : 'rejected',
            'overtime_approved_minutes' => $approve ? (int) ($data['minutes'] ?? $day->overtime_minutes) : 0,
            'overtime_decided_by' => $request->user()->id,
            'overtime_decided_at' => now(),
        ])->save();

        return back()->with('success', $approve ? 'Heures supplémentaires validées.' : 'Heures supplémentaires refusées.');
    }

    public function decidePermission(Request $request, AttendanceLatePermission $permission): RedirectResponse
    {
        abort_unless($permission->status === 'pending', 422, 'Cette demande a déjà été traitée.');
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])]]);
        $permission->forceFill([
            'status' => $data['decision'] === 'approve' ? 'approved' : 'rejected',
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ])->save();

        return back()->with('success', $data['decision'] === 'approve' ? 'Permission accordée : pas de retard compté avant '.$permission->arrive_by.'.' : 'Permission refusée.');
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::in($this->attendance->candidateUsers()->pluck('id')->all())],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [], ['user_id' => 'employé', 'starts_on' => 'début', 'ends_on' => 'fin']);

        $overlap = AttendanceLeave::query()->where('user_id', $data['user_id'])
            ->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['starts_on' => 'Cet employé a déjà un congé sur une partie de ces dates.']);
        }

        AttendanceLeave::query()->create($data + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Congé payé enregistré : ces jours ne comptent ni en absence ni en retard.');
    }

    public function destroyLeave(AttendanceLeave $leave): RedirectResponse
    {
        $leave->delete();

        return back()->with('success', 'Congé supprimé.');
    }

    public function storeSunday(Request $request): RedirectResponse
    {
        $data = $request->validate(['work_date' => ['required', 'date_format:Y-m-d']], [], ['work_date' => 'dimanche']);
        $date = Carbon::createFromFormat('Y-m-d', $data['work_date'], AttendanceService::TIMEZONE);
        if (! $date->isSunday()) {
            throw ValidationException::withMessages(['work_date' => 'Choisis un dimanche.']);
        }
        AttendanceOpenSunday::query()->firstOrCreate(['work_date' => $date->toDateString()], ['created_by' => $request->user()->id]);

        return back()->with('success', 'Dimanche '.$date->format('d/m/Y').' ouvert : il compte comme une journée normale.');
    }

    public function destroySunday(AttendanceOpenSunday $sunday): RedirectResponse
    {
        $sunday->delete();

        return back()->with('success', 'Dimanche fermé.');
    }

    public function saveAward(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'prize_amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'prize_label' => ['nullable', 'string', 'max:255'],
        ], [], ['prize_amount' => 'montant du prix']);
        $month = Carbon::createFromFormat('Y-m', $data['month'], AttendanceService::TIMEZONE)->startOfMonth();
        if ($month->gt($this->attendance->now())) {
            throw ValidationException::withMessages(['month' => 'Ce mois n’a pas encore commencé.']);
        }

        $employees = $this->attendance->candidateUsers()->filter(fn (User $u) => $this->attendance->isSubject($u))->values();
        $winners = $this->attendance->ranking($employees, $month)->where('is_best', true)->values();
        if ($winners->isEmpty()) {
            throw ValidationException::withMessages(['prize_amount' => 'Aucun employé à classer pour ce mois.']);
        }
        $share = intdiv((int) $data['prize_amount'], $winners->count());

        DB::transaction(function () use ($month, $data, $winners, $share, $request): void {
            $award = AttendanceMonthlyAward::query()->updateOrCreate(
                ['month' => $month->toDateString()],
                ['prize_amount' => (int) $data['prize_amount'], 'prize_label' => $data['prize_label'] ?? null, 'created_by' => $request->user()->id],
            );
            $award->winners()->delete();
            foreach ($winners as $row) {
                AttendanceAwardWinner::query()->create([
                    'award_id' => $award->id,
                    'user_id' => $row['user']->id,
                    'share_amount' => $share,
                    'absences' => $row['absent_days'],
                    'late_minutes' => $row['late_minutes'],
                ]);
            }
        });

        return redirect()->route('attendance.admin', ['tab' => 'mois', 'month' => $month->format('Y-m')])
            ->with('success', $winners->count() > 1
                ? 'Prix enregistré : '.$winners->count().' gagnants à égalité, '.number_format($share, 0, ',', ' ').' F chacun, ajoutés à leur salaire du mois.'
                : 'Prix enregistré pour '.$winners->first()['user']->name.', ajouté à son salaire du mois.');
    }

    private function position(Request $request): array
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        return [(float) $data['latitude'], (float) $data['longitude'], (int) $data['accuracy']];
    }

    private function refused(string $result, int $distance, int $accuracy, User $user, bool $offerOrderMode = true): JsonResponse
    {
        $message = strtr(self::REFUSAL_MESSAGES[$result], [
            ':accuracy' => (string) $accuracy,
            ':distance' => $distance >= 1000 ? number_format($distance / 1000, 1, ',', ' ').' km' : $distance.' m',
            ':radius' => (string) $this->attendance->settings()->radius_meters,
        ]);

        return response()->json([
            'ok' => false,
            'result' => $result,
            'message' => $message,
            'offer_order_mode' => $offerOrderMode && $result === 'too_far' && $this->attendance->canTakeOrders($user),
        ], 422);
    }

    private function time(Carbon $at): string
    {
        return $at->copy()->setTimezone(AttendanceService::TIMEZONE)->format('H:i');
    }

    private function duration(int $minutes): string
    {
        return $minutes >= 60 ? intdiv($minutes, 60).' h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) : $minutes.' min';
    }
}
