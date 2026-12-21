<?php

namespace App\Http\Controllers;

use App\Models\Orders\Order;
use App\Models\FinanceGeneralCashSetting;
use App\Models\User;
use App\Notifications\FinanceWorkflowNotification;
use App\Services\EmployeeSalesBonusService;
use App\Services\CourierWeeklyBonusCalculator;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourierWeeklyBonusController extends Controller
{
    public function index(Request $request, CourierWeeklyBonusCalculator $calculator)
    {
        $viewer = $request->user();
        $isBigManager = $viewer && app(EmployeeSalesBonusService::class)->isBigManager($viewer);
        $canManageWeekData = $viewer?->user_type === User::ROLE_MANAGER && ! $isBigManager;
        $weekStart = $request->query('week');
        $week = $weekStart ? DB::table('courier_bonus_weeks')->where('week_start', $weekStart)->first() : DB::table('courier_bonus_weeks')->latest('week_start')->first();
        $suggestedWeekStart = $week
            ? Carbon::parse($week->week_end)->next(Carbon::MONDAY)->toDateString()
            : now()->startOfWeek(Carbon::MONDAY)->toDateString();
        $suggestedWeekEnd = Carbon::parse($suggestedWeekStart)->addDays(5)->toDateString();
        $periodDays = $week ? Carbon::parse($week->week_start)->diffInDays(Carbon::parse($week->week_end)) + 1 : 0;
        $weeks = DB::table('courier_bonus_weeks')->orderByDesc('week_start')->limit(30)->get();
        $courierSearch = trim((string) $request->query('courier_search', ''));
        $courierTotal = User::query()->where('user_type', User::ROLE_LIVREUR)->where('active', true)->count();
        $couriers = User::query()->where('user_type', User::ROLE_LIVREUR)->where('active', true)
            ->when($courierSearch !== '', fn ($query) => $query->where(fn ($search) => $search->where('name', 'like', '%'.$courierSearch.'%')->orWhere('phone', 'like', '%'.$courierSearch.'%')))
            ->orderBy('name')->paginate(12, ['*'], 'courier_page')->withQueryString();
        $ratings = $week ? DB::table('courier_bonus_ratings')->where('week_id', $week->id)->get()->keyBy('courier_id') : collect();
        $result = $week ? $calculator->calculate($week) : null;
        $deliveredOrders = $week ? $calculator->deliveredOrders($week) : collect();
        $autoPresence = $deliveredOrders->filter(fn (Order $order) => $order->delivered_at)
            ->groupBy(fn (Order $order) => $order->user_id.'|'.$order->delivered_at->toDateString())
            ->map(fn ($orders) => $orders->pluck('code')->filter()->values()->all());
        $eligibleIds = $result ? $result['orders']->pluck('id')->flip() : collect();
        $ineligibleOrders = $deliveredOrders->reject(fn (Order $order) => $eligibleIds->has($order->id))->map(function (Order $order): Order {
            $due = max(0, (int) ($order->montant ?? ((int) $order->total + (int) $order->tax)));
            $confirmed = (int) $order->payments->whereIn('status', ['collected', 'confirmed'])->sum('amount');
            $issues = [];
            if ($order->delivery_mode === 'expedition' && $order->deliveryPhotos->isEmpty()) $issues[] = 'preuve de l’expédition absente';
            if ((int) $order->paid_amount < $due || $confirmed < $due) $issues[] = 'encaissement incomplet';
            $order->setAttribute('bonus_exclusion_reason', implode(' · ', $issues));
            return $order;
        })->values();
        $ontimeCount = $result ? collect($result['points'])->sum('speed') : 0;
        $savedAwards = $week ? DB::table('courier_bonus_awards')->where('week_id', $week->id)->get()->keyBy('courier_id') : collect();
        $isLocked = $week && in_array($week->status, ['manager_validated', 'approved'], true);
        $periodSnapshot = $week && $week->result_snapshot ? (json_decode($week->result_snapshot, true) ?: []) : [];
        $lockedTotal = $isLocked ? (int) $savedAwards->sum('total_amount') : ($result['distributed'] ?? 0);
        $professionalismRedistributed = $isLocked
            ? (array_key_exists('professionalism_redistributed', $periodSnapshot)
                ? (bool) $periodSnapshot['professionalism_redistributed']
                : $savedAwards->every(fn ($award) => (int) (json_decode($award->snapshot, true)['points']['professionalism'] ?? 0) <= 0))
            : ! in_array('professionalism', $result['active_criteria'] ?? [], true);
        $lockedDeliveryIds = $isLocked ? $savedAwards->flatMap(fn ($award) => (json_decode($award->snapshot, true)['points']['orders'] ?? []))->unique() : collect();
        $displayRows = $isLocked
            ? $savedAwards->map(function ($award): array {
                $snapshot = json_decode($award->snapshot, true) ?: [];
                return ['name' => $award->courier_name, 'points' => $snapshot['points'] ?? [], 'amounts' => ['productivity' => $award->productivity_amount, 'speed' => $award->speed_amount, 'presence' => $award->presence_amount, 'professionalism' => $award->professionalism_amount], 'total' => $award->total_amount];
            })
            : collect($result['points'] ?? [])->map(fn ($point, $id): array => ['name' => $point['courier']->name, 'points' => $point, 'amounts' => $result['awards'][$id], 'total' => array_sum($result['awards'][$id])])->values();
        $filteredResultRows = collect($displayRows)->filter(fn ($row) => $courierSearch === '' || str_contains(mb_strtolower($row['name']), mb_strtolower($courierSearch)))->values();
        $resultPageNumber = LengthAwarePaginator::resolveCurrentPage('result_page');
        $resultPage = new LengthAwarePaginator(
            $filteredResultRows->forPage($resultPageNumber, 12)->values(),
            $filteredResultRows->count(),
            12,
            $resultPageNumber,
            ['path' => $request->url(), 'pageName' => 'result_page', 'query' => $request->query()]
        );
        $ontimeCount = collect($displayRows)->sum(fn ($row) => (int) ($row['points']['speed'] ?? 0));
        if ($isLocked && isset($periodSnapshot['ineligible_orders'])) $ineligibleOrders = collect($periodSnapshot['ineligible_orders']);
        else $ineligibleOrders = $ineligibleOrders->map(fn (Order $order) => ['code' => $order->code, 'courier' => $order->user?->name ?? 'Livreur inconnu', 'reason' => $order->bonus_exclusion_reason]);
        $deliveredCount = $isLocked ? (int) ($periodSnapshot['delivered_count'] ?? $lockedDeliveryIds->count()) : $deliveredOrders->count();
        $audits = $week ? DB::table('courier_bonus_audits')->leftJoin('users', 'users.id', '=', 'courier_bonus_audits.actor_id')->where('week_id', $week->id)->orderByDesc('courier_bonus_audits.id')->limit(30)->get(['courier_bonus_audits.*', 'users.name as actor_name']) : collect();
        $isGeneralCashier = (int) FinanceGeneralCashSetting::query()->whereKey(1)->value('cashier_user_id') === (int) $viewer?->id;
        $pendingPayoutCount = $isGeneralCashier
            ? DB::table('courier_bonus_payout_requests')->whereIn('status', ['requested', 'approved'])->count()
            : 0;

        return view('courier-bonuses.index', compact('week', 'weeks', 'suggestedWeekStart', 'suggestedWeekEnd', 'periodDays', 'couriers', 'courierTotal', 'courierSearch', 'ratings', 'result', 'audits', 'savedAwards', 'isLocked', 'lockedTotal', 'lockedDeliveryIds', 'resultPage', 'ineligibleOrders', 'ontimeCount', 'deliveredCount', 'periodSnapshot', 'professionalismRedistributed', 'autoPresence', 'pendingPayoutCount', 'isBigManager', 'canManageWeekData', 'isGeneralCashier'));
    }

    public function storeWeek(Request $request)
    {
        $data = $request->validate([
            'week_start' => ['required', 'date'],
            'week_end' => ['required', 'date', 'after_or_equal:week_start'],
            'budget' => ['required', 'integer', 'min:0', 'max:15000'],
        ]);
        $start = Carbon::parse($data['week_start'])->startOfDay();
        $end = Carbon::parse($data['week_end'])->startOfDay();
        $existing = DB::table('courier_bonus_weeks')->where('week_start', $start->toDateString())->first();
        if ($existing) return redirect()->route('courier-bonuses.index', ['week' => $start->toDateString()])->with('success', 'Une période de primes commence déjà à cette date.');
        $id = DB::table('courier_bonus_weeks')->insertGetId(['week_start' => $start->toDateString(), 'week_end' => $end->toDateString(), 'budget' => $data['budget'], 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->audit($id, 'week_created', 'Création de la semaine de primes.', null, ['budget' => $data['budget']]);
        return redirect()->route('courier-bonuses.index', ['week' => $start->toDateString()])->with('success', 'Semaine créée. Les présences sont calculées depuis les livraisons ; le responsable peut saisir les notes de professionnalisme.');
    }

    public function saveInputs(Request $request, int $week)
    {
        $this->authorizeShopManager($request);
        $period = $this->editableWeek($week);
        $data = $request->validate([
            'correction_reason' => ['required', 'string', 'min:3', 'max:500'],
            'ratings' => ['required', 'array', 'min:1', 'max:1'], 'ratings.*' => ['required', 'array'],
            'ratings.*.politeness' => ['required', 'integer', 'between:0,2'], 'ratings.*.presentation' => ['required', 'integer', 'between:0,2'],
            'ratings.*.instructions' => ['required', 'integer', 'between:0,2'], 'ratings.*.money_handling' => ['required', 'integer', 'between:0,2'],
            'ratings.*.discipline' => ['required', 'integer', 'between:0,2'],
        ]);
        DB::transaction(function () use ($request, $period, $data): void {
            foreach (($data['ratings'] ?? []) as $courierId => $rating) {
                abort_unless(User::query()->whereKey($courierId)->where('user_type', User::ROLE_LIVREUR)->where('active', true)->exists(), 422);
                $old = DB::table('courier_bonus_ratings')->where('week_id', $period->id)->where('courier_id', $courierId)->first();
                DB::table('courier_bonus_ratings')->updateOrInsert(['week_id' => $period->id, 'courier_id' => $courierId], $rating + ['recorded_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => $old->created_at ?? now()]);
                if (! $old || collect($rating)->diffAssoc((array) $old)->isNotEmpty()) $this->audit($period->id, 'rating_corrected', 'Note professionnelle corrigée pour le livreur #'.$courierId.'. Motif : '.$data['correction_reason'], (array) $old, $rating);
            }
        });
        return back()->with('success', 'Évaluation professionnelle enregistrée. Les présences sont calculées automatiquement depuis les livraisons.');
    }

    public function saveLateException(Request $request, int $week, Order $order, CourierWeeklyBonusCalculator $calculator)
    {
        $this->authorizeShopManager($request);
        $period = $this->editableWeek($week);
        $data = $request->validate(['reason' => ['required', 'string', 'min:8', 'max:1000']]);
        $eligibleOrder = $calculator->eligibleOrders($period)->firstWhere('id', $order->id);
        abort_unless($eligibleOrder, 404);
        abort_if(! $eligibleOrder->courier_departed_at || ! $eligibleOrder->delivered_at
            || $eligibleOrder->courier_departed_at->greaterThanOrEqualTo($eligibleOrder->delivered_at)
            || $eligibleOrder->courier_departed_at->diffInSeconds($eligibleOrder->delivered_at) <= 45 * 60,
            422, 'Cette commande ne présente pas de retard mesurable supérieur à 45 minutes.');
        DB::table('courier_bonus_late_exceptions')->updateOrInsert(
            ['week_id' => $period->id, 'order_id' => $order->id],
            ['reason' => $data['reason'], 'validated_by' => $request->user()->id, 'validated_at' => now(), 'updated_at' => now(), 'created_at' => now()]
        );
        $this->audit($period->id, 'late_exception_validated', 'Retard exceptionnel validé pour '.$order->code, null, ['order_id' => $order->id, 'reason' => $data['reason']]);
        return back()->with('success', 'Exception de retard validée.');
    }

    public function validateWeek(Request $request, int $week, CourierWeeklyBonusCalculator $calculator)
    {
        $this->authorizeShopManager($request);
        $period = $this->editableWeek($week);
        if (Carbon::parse($period->week_end)->endOfDay()->isFuture()) {
            throw ValidationException::withMessages([
                'week' => 'La période de primes est encore en cours. Tu pourras la soumettre au manager après sa date de fin, lorsque les livraisons de la période seront terminées.',
            ]);
        }
        $result = $calculator->calculate($period);
        $allDelivered = $calculator->deliveredOrders($period);
        $eligibleIds = $result['orders']->pluck('id')->flip();
        $excluded = $allDelivered->reject(fn (Order $order) => $eligibleIds->has($order->id))->map(function (Order $order): array {
            $due = max(0, (int) ($order->montant ?? ((int) $order->total + (int) $order->tax)));
            $confirmed = (int) $order->payments->whereIn('status', ['collected', 'confirmed'])->sum('amount');
            $issues = [];
            if ($order->delivery_mode === 'expedition' && $order->deliveryPhotos->isEmpty()) $issues[] = 'preuve de l’expédition absente';
            if ((int) $order->paid_amount < $due || $confirmed < $due) $issues[] = 'encaissement incomplet';
            return ['code' => $order->code, 'courier' => $order->user?->name ?? 'Livreur inconnu', 'reason' => implode(' · ', $issues)];
        })->values()->all();
        $snapshot = [
            'delivered_count' => $allDelivered->count(),
            'eligible_count' => $result['orders']->count(),
            'ineligible_orders' => $excluded,
            'active_criteria' => $result['active_criteria'],
            'professionalism_redistributed' => ! in_array('professionalism', $result['active_criteria'], true),
        ];
        $previousAwards = DB::table('courier_bonus_awards')->where('week_id', $period->id)->get()->map(fn ($award) => ['courier' => $award->courier_name, 'productivity' => $award->productivity_amount, 'speed' => $award->speed_amount, 'presence' => $award->presence_amount, 'professionalism' => $award->professionalism_amount, 'total' => $award->total_amount])->all();
        $newAwards = collect($result['awards'])->map(function ($amounts, $courierId) use ($result): array {
            return ['courier' => $result['points'][$courierId]['courier']->name, ...$amounts, 'total' => array_sum($amounts)];
        })->values()->all();
        DB::transaction(function () use ($period, $request, $result, $snapshot, $previousAwards, $newAwards): void {
            DB::table('courier_bonus_awards')->where('week_id', $period->id)->delete();
            foreach ($result['awards'] as $courierId => $amounts) {
                $point = $result['points'][$courierId];
                DB::table('courier_bonus_awards')->insert([
                    'week_id' => $period->id, 'courier_id' => $courierId, 'courier_name' => $point['courier']->name,
                    'productivity_amount' => $amounts['productivity'], 'speed_amount' => $amounts['speed'], 'presence_amount' => $amounts['presence'],
                    'professionalism_amount' => $amounts['professionalism'], 'total_amount' => array_sum($amounts),
                    'snapshot' => json_encode(['points' => array_intersect_key($point, array_flip(['productivity', 'speed', 'presence', 'professionalism', 'orders'])), 'distributed' => $result['distributed']], JSON_UNESCAPED_UNICODE),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('courier_bonus_weeks')->where('id', $period->id)->update(['status' => 'manager_validated', 'manager_validated_by' => $request->user()->id, 'manager_validated_at' => now(), 'result_snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            $this->audit($period->id, $previousAwards ? 'calculation_revalidated' : 'manager_validated', 'Le responsable boutique a vérifié et soumis les données au manager.', $previousAwards ?: null, ['distributed' => $result['distributed'], 'eligible_deliveries' => $result['orders']->count(), 'awards' => $newAwards]);
        });
        $bigManagers = User::query()->with('employeeProfile')->where('user_type', User::ROLE_MANAGER)->where('active', true)->get()
            ->filter(fn (User $user): bool => app(EmployeeSalesBonusService::class)->isBigManager($user));
        foreach ($bigManagers as $manager) {
            $manager->notify(new FinanceWorkflowNotification(
                'Primes des livreurs à vérifier',
                'Le responsable boutique a soumis les primes de la semaine du '.Carbon::parse($period->week_start)->format('d/m/Y').'.',
                route('courier-bonuses.index', ['week' => $period->week_start]),
                'workspace_premium',
            ));
        }
        return back()->with('success', 'Calcul soumis au manager pour validation finale. Les livreurs pourront demander leur prime après son approbation.');
    }

    public function decide(Request $request, int $week, EmployeeSalesBonusService $employeeBonuses)
    {
        abort_unless($request->user()?->user_type === User::ROLE_MANAGER && $employeeBonuses->isBigManager($request->user()), 403, 'Seul le Big Manager peut valider définitivement les primes hebdomadaires.');
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected'], 'decision_note' => ['nullable', 'string', 'max:1000']]);
        if ($data['decision'] === 'rejected') $request->validate(['decision_note' => ['required', 'string', 'min:5', 'max:1000']]);
        $period = DB::table('courier_bonus_weeks')->where('id', $week)->first();
        abort_unless($period, 404);
        abort_unless($period->status === 'manager_validated', 409, 'Seules les semaines vérifiées par le responsable boutique peuvent être validées.');
        DB::transaction(function () use ($period, $request, $data): void {
            DB::table('courier_bonus_weeks')->where('id', $period->id)->update(['status' => $data['decision'], 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_note' => $data['decision_note'] ?? null, 'updated_at' => now()]);
            $this->audit($period->id, $data['decision'], $data['decision'] === 'approved' ? 'Primes approuvées par le manager.' : $data['decision_note'], ['status' => $period->status], ['status' => $data['decision']]);
        });
        if ($data['decision'] === 'approved') {
            $awards = DB::table('courier_bonus_awards')->where('week_id', $period->id)->where('total_amount', '>', 0)->get(['courier_id', 'total_amount']);
            foreach ($awards as $award) {
                $courier = User::query()->find($award->courier_id);
                $courier?->notify(new FinanceWorkflowNotification(
                    'Ta prime hebdomadaire est validée',
                    'Ta prime de '.number_format((int) $award->total_amount, 0, ',', ' ').' F CFA pour la semaine du '.Carbon::parse($period->week_start)->format('d/m/Y').' est disponible. Tu peux demander son retrait dans Mon espace personnel.',
                    route('employees.self-service'),
                    'workspace_premium',
                ));
            }
        } else {
            $submitter = User::query()->find($period->manager_validated_by);
            $submitter?->notify(new FinanceWorkflowNotification(
                'Correction demandée pour les primes livreurs',
                'Le manager a demandé une correction pour la semaine du '.Carbon::parse($period->week_start)->format('d/m/Y').'. Motif : '.$data['decision_note'],
                route('courier-bonuses.index', ['week' => $period->week_start]),
                'edit_note',
            ));
        }
        return back()->with('success', $data['decision'] === 'approved' ? 'Primes approuvées par le manager. Les livreurs peuvent maintenant demander leur retrait.' : 'Calcul rejeté. Le responsable boutique peut corriger puis soumettre à nouveau.');
    }

    public function removeLegacyDirectorApproval(Request $request, int $week)
    {
        abort_unless($request->user()->isAdmin(), 403);

        DB::transaction(function () use ($request, $week): void {
            $period = DB::table('courier_bonus_weeks')->where('id', $week)->lockForUpdate()->first();
            abort_unless($period, 404);
            abort_unless(
                in_array($period->status, ['approved', 'rejected'], true)
                    && (int) $period->decided_by === (int) $request->user()->id,
                409,
                'Tu peux retirer uniquement une ancienne décision que tu as prise toi-même.'
            );

            DB::table('courier_bonus_weeks')->where('id', $period->id)->update([
                'status' => 'manager_validated',
                'decided_by' => null,
                'decided_at' => null,
                'decision_note' => null,
                'updated_at' => now(),
            ]);
            $this->audit(
                $period->id,
                'legacy_director_approval_removed',
                'Ancienne décision du DG retirée à sa demande. Les primes calculées, demandes de retrait et paiements sont conservés.',
                ['status' => $period->status, 'decided_by' => (int) $period->decided_by, 'decided_at' => $period->decided_at],
                ['status' => 'manager_validated', 'awards_preserved' => true, 'payouts_preserved' => true]
            );
        });

        return redirect()->route('courier-bonuses.index', ['week' => DB::table('courier_bonus_weeks')->where('id', $week)->value('week_start')])
            ->with('success', 'Ton ancienne validation a été retirée. Les primes, demandes de retrait et paiements restent conservés; la semaine attend maintenant la décision du manager.');
    }

    public function export(int $week): StreamedResponse
    {
        $period = DB::table('courier_bonus_weeks')->where('id', $week)->first();
        abort_unless($period, 404);
        $rows = DB::table('courier_bonus_awards')->join('users', 'users.id', '=', 'courier_bonus_awards.courier_id')->where('week_id', $week)->orderBy('users.name')->get(['users.name', 'productivity_amount', 'speed_amount', 'presence_amount', 'professionalism_amount', 'total_amount']);
        return response()->streamDownload(function () use ($rows): void {
            $file = fopen('php://output', 'w');
            fprintf($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Livreur', 'Productivité (F CFA)', 'Rapidité (F CFA)', 'Présence (F CFA)', 'Professionnalisme (F CFA)', 'Total (F CFA)'], ';');
            foreach ($rows as $row) fputcsv($file, array_values((array) $row), ';');
            fclose($file);
        }, 'primes-livreurs-'.$period->week_start.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function editableWeek(int $id): object
    {
        $week = DB::table('courier_bonus_weeks')->where('id', $id)->first();
        abort_unless($week, 404);
        abort_if(in_array($week->status, ['approved', 'manager_validated'], true), 409, 'Cette période est verrouillée jusqu’à sa validation par le manager.');
        return $week;
    }

    private function authorizeShopManager(Request $request): void
    {
        $user = $request->user();
        abort_unless($user?->user_type === User::ROLE_MANAGER, 403);
        abort_if(app(EmployeeSalesBonusService::class)->isBigManager($user), 403, 'La saisie et la première vérification sont réservées au responsable boutique.');
    }

    private function audit(int $weekId, string $event, ?string $reason, ?array $before, ?array $after): void
    {
        DB::table('courier_bonus_audits')->insert(['week_id' => $weekId, 'actor_id' => auth()->id(), 'event' => $event, 'reason' => $reason, 'before_data' => $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null, 'after_data' => $after ? json_encode($after, JSON_UNESCAPED_UNICODE) : null, 'created_at' => now(), 'updated_at' => now()]);
    }
}
