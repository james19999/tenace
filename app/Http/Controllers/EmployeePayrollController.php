<?php

namespace App\Http\Controllers;

use App\Models\EmployeePayrollPayment;
use App\Models\EmployeePayrollPeriod;
use App\Models\EmployeeProfile;
use App\Models\FinanceAuditEvent;
use App\Models\FinanceEquipmentPurchaseSetting;
use App\Models\FinanceExpenseRequest;
use App\Models\FinanceStaffAdvance;
use App\Models\StockLocation;
use App\Models\User;
use App\Notifications\FinanceWorkflowNotification;
use App\Services\CourierWeeklyBonusCalculator;
use App\Services\FinanceCashLedgerService;
use App\Services\FinanceExpenseWorkflowService;
use App\Services\StockModuleSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Carbon\Carbon;

class EmployeePayrollController extends Controller
{
    public function selfService(Request $request): View
    {
        return $this->renderSelfService($request, 'payroll');
    }

    public function selfServicePurchases(Request $request): View
    {
        return $this->renderSelfService($request, 'purchases');
    }

    public function dailyShopPerformance(Request $request): JsonResponse
    {
        $employee = $request->user();
        abort_unless(in_array($employee->user_type, [User::ROLE_MANAGER, User::ROLE_SECRETARY, User::ROLE_CALL_CENTER], true), 403);
        $snapshot = app(\App\Services\DailyShopPerformanceBonusService::class)->employeeSnapshot($employee, now(), false);
        $history = app(\App\Services\DailyShopPerformanceBonusService::class)->employeeMonthHistory($employee, now());

        return response()->json([
            'snapshot' => $snapshot,
            'month_bonus' => (int) $history->sum('bonus_amount'),
            'today_bonus' => (int) $snapshot['bonus'],
        ]);
    }

    private function renderSelfService(Request $request, string $activePage): View
    {
        $employee = $request->user();
        abort_unless($this->isEmployeeRole($employee), 403);
        $hasSalesBonus = $employee->user_type === User::ROLE_MANAGER;
        $employeeShopLocation = $employee->primaryStockLocation;
        if ($employee->user_type === User::ROLE_WHOLESALER) {
            $wholesaleLocationId = app(StockModuleSettingsService::class)->rules()['wholesale_sales_location_id'] ?? null;
            if ($wholesaleLocationId) {
                $employeeShopLocation = StockLocation::query()->find($wholesaleLocationId) ?? $employeeShopLocation;
            }
        }
        $profile = EmployeeProfile::query()->firstOrCreate(['user_id' => $employee->id]);
        $employee->setRelation('employeeProfile', $profile);
        $currentPeriod = $activePage === 'payroll'
            ? $this->ensureCurrentSalaryPeriod($employee, $profile)
            : null;

        $salesBonusService = app(\App\Services\EmployeeSalesBonusService::class);
        $currentSalesBonus = $activePage === 'payroll'
            ? ($currentPeriod ? $salesBonusService->refreshPeriod($currentPeriod) : (int) $salesBonusService->calculate($employee, now())['amount'])
            : 0;
        $currentSalesBonusPaid = (int) ($currentPeriod?->sales_bonus_paid ?? 0);

        $dailyShopPerformance = null;
        $dailyShopPerformanceHistory = collect();
        $dailyShopBonusMonthTotal = 0;
        $dailyShopBonusRequest = null;
        $dailyShopBonusRequestHistory = collect();
        $unclaimedDailyBonuses = collect();
        $dailySalaryBonusMonthTotal = 0;
        if ($activePage === 'payroll' && in_array($employee->user_type, [User::ROLE_MANAGER, User::ROLE_SECRETARY, User::ROLE_CALL_CENTER], true)) {
            $dailyBonusService = app(\App\Services\DailyShopPerformanceBonusService::class);
            $dailyShopPerformance = $dailyBonusService->employeeSnapshot($employee, now());
            $dailyShopPerformanceHistory = $dailyBonusService->employeeMonthHistory($employee, now());
            $dailyShopBonusMonthTotal = (int) $dailyShopPerformanceHistory->sum('bonus_amount');
            $dailyShopBonusRequest = DB::table('employee_daily_bonus_requests')->where('employee_id', $employee->id)->whereDate('bonus_date', now()->toDateString())->first();
            $unclaimedDailyBonuses = $dailyBonusService->employeeUnclaimedBonusDays($employee, now());
            $dailyShopBonusRequestHistory = DB::table('employee_daily_bonus_requests as r')->leftJoin('users as h', 'h.id', '=', 'r.handled_by')->where('r.employee_id', $employee->id)->orderByDesc('r.bonus_date')->limit(60)->get(['r.*', 'h.name as handler_name']);
            $dailySalaryBonusMonthTotal = (int) DB::table('employee_daily_bonus_requests')->where('employee_id', $employee->id)->where('payout_method', 'salary')->where('status', 'added_to_salary')->whereBetween('bonus_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('amount');
        }
        if ($currentPeriod && ! $currentPeriod->period_start->isSameMonth(now())) {
            // January unlocked early: December daily bonuses stay on December and are carried forward.
            $dailySalaryBonusMonthTotal = $this->dailySalaryBonusAmount($currentPeriod);
        }
        if ($currentPeriod) {
            $currentPeriod->setAttribute('daily_performance_bonus_amount', $dailySalaryBonusMonthTotal);
        }

        $periods = EmployeePayrollPeriod::query()->where('user_id', $employee->id)->whereNotNull('available_at')
            ->with(['payments.payer', 'staffAdvances.creator', 'staffAdvances.financeExpensePayment.expense'])
            ->orderByDesc('period_start')->limit(12)->get();
        $periods->each(function (EmployeePayrollPeriod $period) use ($employee, $salesBonusService): void {
            $salesBonusService->refreshPeriod($period);
            $period->setAttribute('daily_performance_bonus_amount', $this->dailySalaryBonusAmount($period));
            $period->setAttribute('loan_deduction_due', $this->monthlyLoanDeductionDue($employee, $period));
        });
        $advanceRequests = FinanceExpenseRequest::query()->with(['approvals.decider', 'payments.payer'])
            ->where('staff_user_id', $employee->id)->whereNotNull('staff_advance_type')
            ->latest('submitted_at')->limit(30)->get();
        $personalLoans = FinanceStaffAdvance::query()->active()->with(['repayments.receiver'])
            ->where('user_id', $employee->id)->where('advance_type', 'loan')
            ->latest('granted_on')->limit(30)->get();
        $currentPeriodSalary = (int) ($currentPeriod?->salary_amount ?? 0) + $currentSalesBonus + $dailySalaryBonusMonthTotal;
        $currentPaid = (int) ($currentPeriod?->payments()->where('kind', 'salary')->sum('amount') ?? 0);
        $currentAdvanced = $currentPeriod ? (int) FinanceStaffAdvance::query()->active()->where('payroll_period_id', $currentPeriod->id)->where('advance_type', 'salary_advance')->sum('amount') : 0;
        $currentPending = $currentPeriod ? (int) FinanceExpenseRequest::query()->where('staff_payroll_period_id', $currentPeriod->id)
            ->whereIn('status', ['awaiting_finance', 'awaiting_director', 'authorized_to_pay', 'partially_paid'])->sum(DB::raw('amount - paid_amount')) : 0;
        $availableForAdvance = max(0, $currentPeriodSalary - $currentPaid - $currentAdvanced - $currentPending - (int) ($currentPeriod?->carried_forward_out ?? 0));
        $salaryAdvanceMonthlyCap = $currentPeriod && $profile->monthly_salary
            ? (int) floor((int) $profile->monthly_salary * 0.30)
            : 0;
        $salaryAdvanceAlreadyGranted = $currentPeriod
            ? (int) FinanceStaffAdvance::query()->active()->where('payroll_period_id', $currentPeriod->id)->where('advance_type', 'salary_advance')->sum('amount')
            : 0;
        $salaryAdvancePending = $currentPeriod
            ? (int) FinanceExpenseRequest::query()->where('staff_payroll_period_id', $currentPeriod->id)
                ->where('staff_advance_type', 'salary_advance')
                ->whereIn('status', ['awaiting_finance', 'awaiting_director', 'authorized_to_pay', 'partially_paid'])
                ->sum(DB::raw('amount - paid_amount'))
            : 0;
        $salaryAdvanceRemainingCap = max(0, $salaryAdvanceMonthlyCap - $salaryAdvanceAlreadyGranted - $salaryAdvancePending);
        $purchaseRequests = class_exists(\App\Models\FinanceEquipmentPurchaseRequest::class)
            ? \App\Models\FinanceEquipmentPurchaseRequest::query()->with(['creator', 'approver', 'issuer', 'reviewer', 'receiptReceiver', 'returnedReceiver'])->where('assigned_to', $employee->id)->latest()->limit(20)->get()
            : collect();
        $purchaseSetting = FinanceEquipmentPurchaseSetting::query()->with('assignee')->find(1);
        $purchaseAssigneeId = $purchaseSetting?->assignee_user_id;
        $canCreatePurchases = (int) $purchaseAssigneeId === (int) $employee->id;
        $canManagePurchases = $canCreatePurchases || $purchaseRequests->isNotEmpty();
        abort_unless($activePage !== 'purchases' || $canManagePurchases, 404);

        $courierBonusWeek = null;
        $courierBonusEstimate = 0;
        $courierPayoutOptions = collect();
        $courierPayoutHistory = collect();
        if ($activePage === 'payroll' && $employee->user_type === User::ROLE_LIVREUR) {
            $weekStart = now()->startOfWeek(Carbon::MONDAY)->toDateString();
            $weekEnd = Carbon::parse($weekStart)->addDays(5)->toDateString();
            $courierBonusWeek = DB::table('courier_bonus_weeks')->where('week_start', $weekStart)->first()
                ?? (object) ['id' => 0, 'week_start' => $weekStart, 'week_end' => $weekEnd, 'budget' => 15000, 'status' => 'draft'];
            $liveResult = app(CourierWeeklyBonusCalculator::class)->calculate($courierBonusWeek);
            if ($courierBonusWeek->id && in_array($courierBonusWeek->status, ['manager_validated', 'approved'], true)) {
                $courierBonusEstimate = (int) DB::table('courier_bonus_awards')->where('week_id', $courierBonusWeek->id)->where('courier_id', $employee->id)->value('total_amount');
            } else {
                $courierBonusEstimate = (int) array_sum($liveResult['awards'][$employee->id] ?? []);
            }

            $payoutWeeks = DB::table('courier_bonus_weeks as w')
                ->join('courier_bonus_awards as a', 'a.week_id', '=', 'w.id')
                ->leftJoin('courier_bonus_payout_requests as r', function ($join) use ($employee): void {
                    $join->on('r.week_id', '=', 'w.id')->where('r.courier_id', '=', $employee->id);
                })
                ->where('w.status', 'approved')->whereDate('w.week_end', '<=', now()->toDateString())
                ->where('a.courier_id', $employee->id)->where('a.total_amount', '>', 0)
                ->orderByDesc('w.week_start')
                ->get(['w.id', 'w.week_start', 'w.week_end', 'a.total_amount', 'r.id as payout_id', 'r.amount as payout_amount', 'r.status as payout_status', 'r.manager_note']);
            $courierPayoutOptions = $payoutWeeks->filter(fn ($row) => in_array($row->payout_status, [null, 'rejected'], true))->values();
            $courierPayoutHistory = DB::table('courier_bonus_payout_requests as r')
                ->join('courier_bonus_weeks as w', 'w.id', '=', 'r.week_id')->where('r.courier_id', $employee->id)
                ->orderByDesc('r.requested_at')->limit(8)
                ->get(['r.id', 'r.amount', 'r.status', 'r.requested_at', 'r.handled_at', 'r.manager_note', 'w.week_start', 'w.week_end']);
        }

        return view('employees.self-service', compact('employee', 'employeeShopLocation', 'profile', 'currentPeriod', 'currentSalesBonus', 'currentSalesBonusPaid', 'hasSalesBonus', 'periods', 'advanceRequests', 'personalLoans', 'purchaseRequests', 'purchaseSetting', 'availableForAdvance', 'salaryAdvanceMonthlyCap', 'salaryAdvanceRemainingCap', 'activePage', 'canManagePurchases', 'canCreatePurchases', 'courierBonusWeek', 'courierBonusEstimate', 'courierPayoutOptions', 'courierPayoutHistory', 'dailyShopPerformance', 'dailyShopPerformanceHistory', 'dailyShopBonusMonthTotal', 'dailyShopBonusRequest', 'dailyShopBonusRequestHistory', 'dailySalaryBonusMonthTotal', 'unclaimedDailyBonuses'));
    }

    public function requestOwnAdvance(Request $request, FinanceExpenseWorkflowService $workflow): RedirectResponse
    {
        $employee = $request->user();
        abort_unless($this->isEmployeeRole($employee), 403);
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000'],
            'advance_type' => ['required', Rule::in(['salary_advance', 'loan'])],
            'submission_key' => ['required', 'uuid'],
        ]);
        $existingRequest = FinanceExpenseRequest::query()->where('submission_key', $data['submission_key'])->first();
        if ($existingRequest) {
            abort_unless((int) $existingRequest->requested_by === (int) $employee->id, 403);
            return redirect()->route('employees.self-service')->with('info', 'Cette demande a déjà été envoyée. Elle apparaît dans le suivi de tes demandes.');
        }
        $period = null;
        if ($data['advance_type'] === 'salary_advance') {
            $profile = EmployeeProfile::query()->where('user_id', $employee->id)->firstOrFail();
            if (! $profile->monthly_salary || ! $profile->salary_effective_from) {
                throw ValidationException::withMessages(['amount' => 'Ton salaire n’est pas encore renseigné. Contacte l’administration pour demander une avance sur salaire.']);
            }

            $period = $this->ensureCurrentSalaryPeriod($employee, $profile);
            if (! $period) {
                throw ValidationException::withMessages(['amount' => 'Le salaire convenu ne s’applique pas encore à ce mois.']);
            }

            $monthlyCap = (int) floor((int) $profile->monthly_salary * 0.30);
            $alreadyAdvanced = (int) FinanceStaffAdvance::query()->active()->where('payroll_period_id', $period->id)->where('advance_type', 'salary_advance')->sum('amount');
            $pendingAdvances = (int) FinanceExpenseRequest::query()->where('staff_payroll_period_id', $period->id)
                ->where('staff_advance_type', 'salary_advance')
                ->whereIn('status', ['awaiting_finance', 'awaiting_director', 'authorized_to_pay', 'partially_paid'])
                ->sum(DB::raw('amount - paid_amount'));
            $remainingCap = max(0, $monthlyCap - $alreadyAdvanced - $pendingAdvances);
            if ((int) $data['amount'] > $remainingCap) {
                throw ValidationException::withMessages(['amount' => 'Le plafond d’avance est de 30 % du salaire mensuel, soit '.number_format($monthlyCap, 0, ',', ' ').' F CFA. Il reste '.number_format($remainingCap, 0, ',', ' ').' F CFA demandables ce mois-ci.']);
            }
        }

        $isLoan = $data['advance_type'] === 'loan';
        $workflow->submit([
            'category_name' => $isLoan ? 'Prêt au personnel' : 'Avance sur salaire',
            'description' => ($isLoan ? 'Demande de prêt' : 'Demande d’avance sur salaire').' de '.$employee->name.' : '.$data['reason'],
            'beneficiary' => $employee->name,
            'amount' => $data['amount'],
            'requested_payment_date' => today()->toDateString(),
            'justification_note' => ($isLoan ? 'Demande personnelle de prêt à rembourser séparément : ' : 'Demande personnelle d’avance sur salaire : ').$data['reason'],
            'staff_user_id' => $employee->id,
            'staff_advance_type' => $data['advance_type'],
            'staff_payroll_period_id' => $period?->id,
            'submission_key' => $data['submission_key'],
        ], $employee);

        return redirect()->route('employees.self-service')->with('success', 'Ta demande a été envoyée à la Direction. Tu verras ici quand elle sera acceptée ou refusée.');
    }

    public function index(User $employee): View
    {
        $this->authorizeAccess($employee);
        $employee->load('employeeProfile');
        if ($employee->employeeProfile) {
            $this->ensureCurrentSalaryPeriod($employee, $employee->employeeProfile);
        }

        $periods = EmployeePayrollPeriod::query()
            ->where('user_id', $employee->id)
            ->with(['payments.payer', 'staffAdvances.creator', 'staffAdvances.financeExpensePayment.expense', 'staffAdvances.employeePayrollPayment.payer', 'availabilityConfirmer'])
            ->orderByDesc('period_start')
            ->paginate(12)
            ->withQueryString();
        $salesBonusService = app(\App\Services\EmployeeSalesBonusService::class);
        $periods->getCollection()->each(function (EmployeePayrollPeriod $period) use ($employee, $salesBonusService): void {
            $salesBonusService->refreshPeriod($period);
            $period->setAttribute('daily_performance_bonus_amount', $this->dailySalaryBonusAmount($period));
            $period->setAttribute('loan_deduction_due', $this->monthlyLoanDeductionDue($employee, $period));
        });
        $pendingAdvanceAmounts = FinanceExpenseRequest::query()
            ->whereIn('staff_payroll_period_id', $periods->getCollection()->pluck('id'))
            ->whereIn('status', ['awaiting_finance', 'awaiting_director', 'authorized_to_pay', 'partially_paid'])
            ->select('staff_payroll_period_id', DB::raw('SUM(amount - paid_amount) as pending_amount'))
            ->groupBy('staff_payroll_period_id')
            ->pluck('pending_amount', 'staff_payroll_period_id');
        $periods->getCollection()->each(function (EmployeePayrollPeriod $period) use ($pendingAdvanceAmounts): void {
            $period->setAttribute('pending_advance_amount', (int) ($pendingAdvanceAmounts[$period->id] ?? 0));
        });

        $activeLoans = FinanceStaffAdvance::query()
            ->with(['repayments' => fn ($query) => $query->select(['id', 'advance_id', 'amount', 'received_at'])])
            ->where('user_id', $employee->id)
            ->where('advance_type', 'loan')
            ->whereColumn('repaid_amount', '<', 'amount')
            ->orderBy('granted_on')
            ->orderBy('id')
            ->get();

        $hasSalesBonus = $employee->user_type === User::ROLE_MANAGER;
        return view('employees.payroll.index', compact('employee', 'periods', 'activeLoans', 'hasSalesBonus'));
    }

    public function createPeriod(Request $request, User $employee): RedirectResponse
    {
        $this->authorizeAccess($employee);
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $profile = $employee->employeeProfile;
        if (! $profile || ! $profile->monthly_salary || ! $profile->salary_effective_from) {
            throw ValidationException::withMessages(['period' => 'Renseigne d’abord le salaire mensuel et sa date d’effet dans le dossier employé.']);
        }

        $periodStart = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $data['period'])->startOfMonth();
        if ($periodStart->lt($profile->salary_effective_from->copy()->startOfMonth())) {
            throw ValidationException::withMessages(['period' => 'Le salaire convenu ne s’applique pas encore à ce mois.']);
        }
        if (EmployeePayrollPeriod::query()->where('user_id', $employee->id)->whereDate('period_start', $periodStart)->exists()) {
            throw ValidationException::withMessages(['period' => 'Le suivi de ce mois existe déjà pour cet employé.']);
        }

        $period = DB::transaction(function () use ($employee, $profile, $periodStart, $data, $request): EmployeePayrollPeriod {
            $period = EmployeePayrollPeriod::query()->create([
                'reference' => 'TMP-'.Str::uuid(),
                'user_id' => $employee->id,
                'period_start' => $periodStart->toDateString(),
                'salary_amount' => $profile->monthly_salary,
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
            ]);
            $period->update(['reference' => sprintf('SAL-%s-%06d', $periodStart->format('Y'), $period->id)]);

            FinanceAuditEvent::query()->create([
                'subject_type' => 'EmployeePayrollPeriod',
                'subject_id' => $period->id,
                'action' => 'salary_period_created',
                'after_values' => [
                    'reference' => $period->reference,
                    'employee' => $employee->name,
                    'period' => $periodStart->format('Y-m'),
                    'salary_amount' => $period->salary_amount,
                ],
                'reason' => $data['note'] ?? null,
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);

            return $period;
        });
        app(\App\Services\EmployeeSalesBonusService::class)->refreshPeriod($period);

        return redirect()->route('employees.payroll.index', $employee->employeeProfile->tracking_id)->with('success', 'Le mois a été préparé. Rends le salaire disponible quand les fonds sont prêts afin que le salarié puisse voir son montant.');
    }

    public function makeSalaryAvailable(Request $request, User $employee, EmployeePayrollPeriod $period): RedirectResponse
    {
        $this->authorizeAccess($employee);
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless((int) $period->user_id === (int) $employee->id, 404);

        app(\App\Services\EmployeeSalesBonusService::class)->refreshPeriod($period);

        $wasPublished = DB::transaction(function () use ($request, $employee, $period): bool {
            $locked = EmployeePayrollPeriod::query()->lockForUpdate()->findOrFail($period->id);
            abort_unless((int) $locked->user_id === (int) $employee->id, 404);
            app(\App\Services\EmployeeSalesBonusService::class)->refreshPeriod($locked);
            if ($locked->available_at) {
                return false;
            }

            $locked->update(['available_at' => now(), 'available_by' => $request->user()->id]);
            FinanceAuditEvent::query()->create([
                'subject_type' => 'EmployeePayrollPeriod',
                'subject_id' => $locked->id,
                'action' => 'salary_made_available_to_employee',
                'after_values' => [
                    'employee' => $employee->name,
                    'period' => $locked->period_start->format('Y-m'),
                    'salary_amount' => $locked->salary_amount,
                    'available_at' => $locked->available_at->toDateTimeString(),
                ],
                'reason' => 'Le DG a rendu le salaire visible dans l’espace personnel du salarié.',
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);

            return true;
        });

        if ($wasPublished) {
            $employee->notify(new FinanceWorkflowNotification(
                'Salaire disponible à consulter',
                'Le DG a rendu visible le salaire et les primes de '.$period->period_start->translatedFormat('F Y').' ('.number_format((int) $period->salary_amount + (int) $period->sales_bonus_amount + $this->dailySalaryBonusAmount($period), 0, ',', ' ').' F CFA) dans ton espace personnel. La remise effective sera confirmée séparément.',
                route('employees.self-service'),
                'payments',
            ));
        }

        return redirect()->route('employees.payroll.index', $employee->employeeProfile->tracking_id)->with(
            $wasPublished ? 'success' : 'info',
            $wasPublished ? 'Le salaire est maintenant visible par le salarié. Son versement en caisse reste à enregistrer séparément.' : 'Ce salaire était déjà visible par le salarié.',
        );
    }

    public function recordPayment(Request $request, User $employee, EmployeePayrollPeriod $period, FinanceCashLedgerService $ledger): RedirectResponse
    {
        $this->authorizeAccess($employee);
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless((int) $period->user_id === (int) $employee->id, 404);
        abort_unless($period->available_at, 409, 'Rends d’abord ce salaire disponible pour le salarié.');

        $data = $request->validate([
            'submission_key' => ['required', 'uuid'],
            'kind' => ['required', Rule::in(['salary'])],
            'net_amount' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($employee, $period, $data, $request, $ledger): void {
            $locked = EmployeePayrollPeriod::query()->lockForUpdate()->findOrFail($period->id);
            if ($locked->payments()->where('submission_key', $data['submission_key'])->exists()) {
                return;
            }
            $alreadyPaid = (int) $locked->payments()->where('kind', 'salary')->sum('amount');
            $alreadyAdvanced = (int) FinanceStaffAdvance::query()->active()->where('payroll_period_id', $locked->id)->where('advance_type', 'salary_advance')->sum('amount');
            $pendingAdvances = (int) FinanceExpenseRequest::query()
                ->where('staff_payroll_period_id', $locked->id)
                ->whereIn('status', ['awaiting_finance', 'awaiting_director', 'authorized_to_pay', 'partially_paid'])
                ->sum(DB::raw('amount - paid_amount'));
            $salesBonus = app(\App\Services\EmployeeSalesBonusService::class)->refreshPeriod($locked);
            $dailySalaryBonus = $this->dailySalaryBonusAmount($locked);
            $remaining = max(0, (int) $locked->salary_amount + $salesBonus + $dailySalaryBonus - $alreadyPaid - $alreadyAdvanced - $pendingAdvances - (int) $locked->carried_forward_out);
            $paidAt = \Illuminate\Support\Carbon::parse($data['paid_at'])->startOfDay();
            $requestedNetAmount = (int) $data['net_amount'];
            $eligibleLoanDues = [];
            $totalLoanDue = 0;
            $monthlyLoans = FinanceStaffAdvance::query()
                ->where('user_id', $employee->id)
                ->where('advance_type', 'loan')
                ->whereIn('repayment_method', ['fixed_amount', 'salary_percent'])
                ->whereColumn('repaid_amount', '<', 'amount')
                ->orderBy('granted_on')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $monthStart = $locked->period_start->copy()->startOfMonth();
            $monthEnd = $monthStart->copy()->addMonth();
            foreach ($monthlyLoans as $loan) {
                if ($monthStart->lt($loan->granted_on->copy()->startOfMonth()) || $paidAt->lt($loan->granted_on->startOfDay())) {
                    continue;
                }
                $scheduled = $loan->repayment_method === 'salary_percent'
                    ? max(1, (int) round(max(0, (int) $locked->salary_amount - (int) $locked->carry_forward_in + $salesBonus + $dailySalaryBonus) * ((float) $loan->repayment_value / 100)))
                    : (int) $loan->repayment_value;
                $alreadyRepaidThisMonth = (int) $loan->repayments()
                    ->where('received_at', '>=', $monthStart)
                    ->where('received_at', '<', $monthEnd)
                    ->where('received_at', '<=', $paidAt->copy()->endOfDay())
                    ->sum('amount');
                $monthlyDue = max(0, $scheduled - $alreadyRepaidThisMonth);
                $outstanding = max(0, (int) $loan->amount - (int) $loan->repaid_amount);
                $due = min($monthlyDue, $outstanding);
                if ($due > 0) {
                    $eligibleLoanDues[] = ['advance' => $loan, 'amount' => $due];
                    $totalLoanDue += $due;
                }
            }
            $deductionCapacity = min($totalLoanDue, $remaining);
            $maximumNetAmount = max(0, $remaining - $deductionCapacity);
            if ($requestedNetAmount > $maximumNetAmount) {
                throw ValidationException::withMessages([
                    'net_amount' => 'Le montant net dépasse le maximum disponible après retenues ('.number_format($maximumNetAmount, 0, ',', ' ').' F CFA).',
                ]);
            }

            $grossSalaryAmount = min($remaining, $requestedNetAmount + $totalLoanDue);
            if ($grossSalaryAmount < 1) {
                throw ValidationException::withMessages([
                    'net_amount' => 'Le montant net doit être supérieur à zéro lorsqu’aucune retenue ne s’applique.',
                ]);
            }
            $remainingForDeduction = $grossSalaryAmount;
            $deductions = [];
            foreach ($eligibleLoanDues as $loanDue) {
                $deduction = min($loanDue['amount'], $remainingForDeduction);
                if ($deduction > 0) {
                    $deductions[] = ['advance' => $loanDue['advance'], 'amount' => $deduction];
                    $remainingForDeduction -= $deduction;
                }
                if ($remainingForDeduction <= 0) {
                    break;
                }
            }
            $deductionTotal = $grossSalaryAmount - $remainingForDeduction;
            $netSalaryAmount = $grossSalaryAmount - $deductionTotal;
            $payment = EmployeePayrollPayment::query()->create([
                'reference' => 'TMP-'.Str::uuid(),
                'submission_key' => $data['submission_key'],
                'period_id' => $locked->id,
                'kind' => $data['kind'],
                'amount' => $grossSalaryAmount,
                'net_amount' => $netSalaryAmount,
                'loan_deduction_amount' => $deductionTotal,
                'payment_reference' => $data['payment_reference'] ?? null,
                'paid_at' => $paidAt,
                'paid_by' => $request->user()->id,
            ]);
            $payment->update(['reference' => sprintf('PAI-%s-%06d', now()->format('Y'), $payment->id)]);

            if ($netSalaryAmount > 0) {
                $movement = $ledger->record([
                    'movement_type' => 'salary_payment',
                    'from_custody' => \App\Services\FinanceCashLedgerService::DISBURSEMENT,
                    'to_custody' => 'external',
                    'amount' => $netSalaryAmount,
                    'source_type' => 'employee_payroll_payment',
                    'source_id' => $payment->id,
                    'source_key' => 'employee-payroll-payment:'.$payment->id,
                    'source_reference' => Str::limit($payment->reference.' · '.$employee->name.' · '.$locked->period_start->format('m/Y'), 120, ''),
                    'occurred_at' => $paidAt,
                    'description' => 'Salaire net remis à '.$employee->name.' pour '.$locked->period_start->translatedFormat('F Y').'.',
                    'created_by' => $request->user()->id,
                    'compartment_key' => $employee->isAdmin() ? 'dg_remuneration' : 'exploitation',
                ]);
                $payment->update(['finance_cash_movement_id' => $movement->id]);
            }

            foreach ($deductions as $deduction) {
                /** @var FinanceStaffAdvance $loan */
                $loan = $deduction['advance'];
                $repayment = $loan->repayments()->create([
                    'employee_payroll_payment_id' => $payment->id,
                    'amount' => $deduction['amount'],
                    'received_at' => $paidAt,
                    'received_by' => $request->user()->id,
                ]);
                $loan->repaid_amount = (int) $loan->repaid_amount + $deduction['amount'];
                $loan->save();
                FinanceAuditEvent::query()->create([
                    'subject_type' => 'FinanceStaffAdvance',
                    'subject_id' => $loan->id,
                    'action' => 'staff_loan_salary_deduction',
                    'after_values' => [
                        'repayment_reference' => $payment->reference,
                        'employee' => $employee->name,
                        'period' => $locked->period_start->format('Y-m'),
                        'deducted_amount' => $deduction['amount'],
                        'repaid_amount' => $loan->repaid_amount,
                        'outstanding_amount' => max(0, (int) $loan->amount - (int) $loan->repaid_amount),
                    ],
                    'reason' => 'Retenue mensuelle automatique sur salaire.',
                    'user_id' => $request->user()->id,
                    'created_at' => now(),
                ]);
            }

            FinanceAuditEvent::query()->create([
                'subject_type' => 'EmployeePayrollPayment',
                'subject_id' => $payment->id,
                'action' => 'salary_payment_paid',
                'after_values' => [
                    'reference' => $payment->reference,
                    'employee' => $employee->name,
                    'period' => $locked->period_start->format('Y-m'),
                    'kind' => $payment->kind,
                    'amount' => $payment->amount,
                    'net_amount' => $payment->net_amount,
                    'loan_deduction_amount' => $payment->loan_deduction_amount,
                    'remaining_after_payment' => $remaining - $payment->amount,
                ],
                'reason' => $payment->payment_reference,
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);
        });

        return redirect()->route('employees.payroll.index', $employee->employeeProfile->tracking_id)->with('success', 'Le salaire a été enregistré. Les retenues de prêt ont été déduites automatiquement et seul le montant net a été retiré de la caisse.');
    }

    public function voucher(Request $request, EmployeePayrollPayment $payment): View
    {
        $this->authorizeAccess($payment->period->employee);
        $payment->load(['period.employee.employeeProfile', 'payer']);
        $payment->period->setAttribute('daily_performance_bonus_amount', $this->dailySalaryBonusAmount($payment->period));

        return view('employees.payroll.voucher', compact('payment'));
    }

    private function authorizeAccess(User $employee): void
    {
        abort_unless($employee->isAdmin() || $this->isEmployeeRole($employee), 404);
        abort_unless(auth()->user()?->isAdmin() || (int) auth()->id() === (int) $employee->id, 403);
    }

    private function isEmployeeRole(User $user): bool
    {
        return in_array($user->user_type, [
            User::ROLE_CALL_CENTER, User::ROLE_SALES, User::ROLE_MANAGER, User::ROLE_SECRETARY,
            User::ROLE_LIVREUR, User::ROLE_CASHIER, User::ROLE_ACCOUNTANT, User::ROLE_COMMERCIAL_MANAGER,
            User::ROLE_WHOLESALER, User::ROLE_IT, User::ROLE_GRAPHIC_DESIGNER, User::ROLE_VIDEOGRAPHER,
        ], true);
    }

    private function ensureCurrentSalaryPeriod(User $employee, EmployeeProfile $profile): ?EmployeePayrollPeriod
    {
        if (! $profile->monthly_salary || ! $profile->salary_effective_from) {
            return null;
        }

        $periodStart = app(\App\Services\YearEndRewardService::class)->currentSalaryPeriodStart();
        $unlockedEarly = $periodStart->greaterThan(now());
        if ($periodStart->lt($profile->salary_effective_from->copy()->startOfMonth())) {
            return null;
        }

        return DB::transaction(function () use ($employee, $profile, $periodStart, $unlockedEarly): EmployeePayrollPeriod {
            User::query()->lockForUpdate()->findOrFail($employee->id);

            $period = EmployeePayrollPeriod::query()
                ->where('user_id', $employee->id)
                ->whereDate('period_start', $periodStart)
                ->lockForUpdate()
                ->first();
            $wasCreated = ! $period;

            if (! $period) {
                $period = EmployeePayrollPeriod::query()->create([
                    'reference' => 'TMP-'.Str::uuid(),
                    'user_id' => $employee->id,
                    'period_start' => $periodStart->toDateString(),
                    'salary_amount' => (int) $profile->monthly_salary,
                    'carry_forward_in' => null,
                    'carried_forward_out' => 0,
                    'note' => 'Suivi mensuel créé automatiquement au début du mois.',
                    'created_by' => $employee->id,
                ]);
                $period->update(['reference' => sprintf('SAL-%s-%06d', $periodStart->format('Y'), $period->id)]);
            }

            $carryForwardWasProcessed = $period->carry_forward_in !== null;
            $previousPeriods = EmployeePayrollPeriod::query()
                ->where('user_id', $employee->id)
                ->whereDate('period_start', '<', $periodStart)
                ->with(['payments:id,period_id,kind,amount', 'staffAdvances:id,payroll_period_id,advance_type,amount,employee_payroll_payment_id,voided_at'])
                ->orderBy('period_start')
                ->lockForUpdate()
                ->get();
            $pendingAmounts = FinanceExpenseRequest::query()
                ->whereIn('staff_payroll_period_id', $previousPeriods->modelKeys())
                ->whereIn('status', ['awaiting_finance', 'awaiting_director', 'authorized_to_pay', 'partially_paid'])
                ->select('staff_payroll_period_id', DB::raw('SUM(amount - paid_amount) as pending_amount'))
                ->groupBy('staff_payroll_period_id')
                ->pluck('pending_amount', 'staff_payroll_period_id');
            $salesBonusService = app(\App\Services\EmployeeSalesBonusService::class);
            $newlyCarriedForward = 0;

            foreach ($previousPeriods as $previousPeriod) {
                $previousBonus = $salesBonusService->refreshPeriod($previousPeriod);
                $salaryPaid = (int) $previousPeriod->payments->where('kind', 'salary')->sum('amount');
                $salaryAdvances = $previousPeriod->staffAdvances->where('advance_type', 'salary_advance');
                $linkedAdvancePaymentIds = $salaryAdvances->pluck('employee_payroll_payment_id')->filter()->map(fn ($id): int => (int) $id)->all();
                $activeSalaryAdvances = $salaryAdvances->whereNull('voided_at');
                $legacyAdvances = (int) $previousPeriod->payments->where('kind', 'advance')
                    ->whereNotIn('id', $linkedAdvancePaymentIds)->sum('amount');
                $paid = $salaryPaid + (int) $activeSalaryAdvances->sum('amount') + $legacyAdvances;
                $pending = (int) ($pendingAmounts[$previousPeriod->id] ?? 0);
                $unspent = max(0, (int) $previousPeriod->salary_amount + $previousBonus + $this->dailySalaryBonusAmount($previousPeriod) - $paid - $pending - (int) $previousPeriod->carried_forward_out);

                if ($unspent > 0) {
                    $previousPeriod->carried_forward_out = (int) $previousPeriod->carried_forward_out + $unspent;
                    $previousPeriod->save();
                    $newlyCarriedForward += $unspent;
                }
            }

            if (! $carryForwardWasProcessed) {
                $period->carry_forward_in = $newlyCarriedForward;
            }
            if ($newlyCarriedForward > 0) {
                $period->salary_amount = (int) $period->salary_amount + $newlyCarriedForward;
                $period->carry_forward_in = (int) $period->carry_forward_in + ($carryForwardWasProcessed ? $newlyCarriedForward : 0);
            }

            $salesBonusService->refreshPeriod($period);

            $wasMadeAvailable = ! $period->available_at;
            $period->available_at ??= $unlockedEarly ? now() : $periodStart;
            $period->save();

            if ($wasCreated || $wasMadeAvailable || ! $carryForwardWasProcessed || $newlyCarriedForward > 0) {
                FinanceAuditEvent::query()->create([
                    'subject_type' => 'EmployeePayrollPeriod',
                    'subject_id' => $period->id,
                    'action' => $period->carry_forward_in > 0 ? 'salary_period_opened_with_carry_forward' : ($wasCreated ? 'salary_period_created' : 'salary_made_available_to_employee'),
                    'after_values' => [
                        'reference' => $period->reference,
                        'employee' => $employee->name,
                        'period' => $periodStart->format('Y-m'),
                        'salary_amount' => $period->salary_amount,
                        'carry_forward_in' => $period->carry_forward_in,
                        'available_at' => $period->available_at->toDateTimeString(),
                    ],
                    'reason' => $unlockedEarly
                        ? 'Salaire de '.$periodStart->translatedFormat('F Y').' débloqué exceptionnellement à l’ouverture des boîtes mystère, avec report du solde salarial non retiré.'
                        : 'Salaire rendu visible automatiquement au début du mois, avec report du solde salarial non retiré.',
                    'user_id' => $employee->id,
                    'created_at' => now(),
                ]);
            }

            return $period->fresh();
        });
    }

    private function monthlyLoanDeductionDue(User $employee, EmployeePayrollPeriod $period): int
    {
        $monthStart = $period->period_start->copy()->startOfMonth();
        $monthEnd = $monthStart->copy()->addMonth();
        $total = 0;
        $loans = FinanceStaffAdvance::query()->where('user_id', $employee->id)
            ->where('advance_type', 'loan')->whereIn('repayment_method', ['fixed_amount', 'salary_percent'])
            ->whereColumn('repaid_amount', '<', 'amount')->orderBy('granted_on')->orderBy('id')->get();
        foreach ($loans as $loan) {
            if ($monthStart->lt($loan->granted_on->copy()->startOfMonth())) {
                continue;
            }
            $planned = $loan->repayment_method === 'salary_percent'
                ? max(1, (int) round(max(0, (int) $period->salary_amount - (int) $period->carry_forward_in + (int) $period->sales_bonus_amount + $this->dailySalaryBonusAmount($period)) * ((float) $loan->repayment_value / 100)))
                : (int) $loan->repayment_value;
            $paidThisMonth = (int) $loan->repayments()->where('received_at', '>=', $monthStart)
                ->where('received_at', '<', $monthEnd)->sum('amount');
            $total += min(max(0, $planned - $paidThisMonth), max(0, (int) $loan->amount - (int) $loan->repaid_amount));
        }

        return min($total, (int) $period->salary_amount + (int) $period->sales_bonus_amount + $this->dailySalaryBonusAmount($period));
    }

    private function dailySalaryBonusAmount(EmployeePayrollPeriod $period): int
    {
        return (int) DB::table('employee_daily_bonus_requests')
            ->where('employee_id', $period->user_id)
            ->where('payout_method', 'salary')
            ->where('status', 'added_to_salary')
            ->whereBetween('bonus_date', [$period->period_start->copy()->startOfMonth()->toDateString(), $period->period_start->copy()->endOfMonth()->toDateString()])
            ->sum('amount');
    }
}
