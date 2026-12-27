<?php

namespace App\Http\Controllers;

use App\Models\EmployeePayrollPeriod;
use App\Models\EmployeeProfile;
use App\Models\FinanceStaffAdvance;
use App\Models\FinanceAuditEvent;
use App\Models\User;
use App\Models\StockLocation;
use App\Services\EmployeeSalesBonusService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeCrmController extends Controller
{
    /**
     * Roles left out of the employee files list (couriers take no salary for
     * now). Their files still open by direct link.
     */
    private const LIST_HIDDEN_ROLES = [User::ROLE_LIVREUR];

    private const EMPLOYEE_ROLES = [
        User::ROLE_ADMIN,
        User::ROLE_CALL_CENTER,
        User::ROLE_SALES,
        User::ROLE_MANAGER,
        User::ROLE_SECRETARY,
        User::ROLE_LIVREUR,
        User::ROLE_CASHIER,
        User::ROLE_ACCOUNTANT,
        User::ROLE_COMMERCIAL_MANAGER,
        User::ROLE_IT,
        User::ROLE_GRAPHIC_DESIGNER,
        User::ROLE_VIDEOGRAPHER,
    ];

    public function index(Request $request): View
    {
        $query = User::query()->with(['employeeProfile', 'primaryStockLocation:id,name', 'responsibleStockLocations:id,name,responsible_user_id'])->whereIn('user_type', $this->listedRoles())
            ->when($request->filled('role'), fn ($users) => $users->where('user_type', (string) $request->query('role')))
            ->when($request->query('status') === 'active', fn ($users) => $users->where('active', true))
            ->when($request->query('status') === 'inactive', fn ($users) => $users->where('active', false))
            ->when($request->filled('q'), function ($users) use ($request): void {
                $search = trim((string) $request->query('q'));
                $users->where(function ($scope) use ($search): void {
                    $scope->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhereHas('employeeProfile', fn ($profile) => $profile
                            ->where('job_title', 'like', '%'.$search.'%')
                            ->orWhere('department', 'like', '%'.$search.'%'));
                });
            })
            ->orderBy('name');

        $month = $this->selectedMonth($request);
        $payrollRows = $this->payrollRows((clone $query)->pluck('id')->all(), $month);
        $employees = $query->paginate(15)->withQueryString();
        $employees->getCollection()->each(function (User $employee): void {
            if (! $employee->employeeProfile) {
                $employee->setRelation('employeeProfile', $employee->employeeProfile()->create());
            } elseif (! $employee->employeeProfile->tracking_id) {
                $employee->employeeProfile->save();
            }
        });

        return view('employees.index', [
            'employees' => $employees,
            'roles' => array_intersect_key($this->roleLabels(), array_flip($this->listedRoles())),
            'filters' => $request->only(['q', 'role', 'status', 'month']),
            'month' => $month,
            'payrollRows' => $payrollRows,
            'payrollTotals' => [
                'salary' => (int) collect($payrollRows)->sum('salary'),
                'salary_remaining' => (int) collect($payrollRows)->sum('salary_remaining'),
                'salaried' => collect($payrollRows)->whereNotNull('salary')->count(),
                'commission_earned' => (int) collect($payrollRows)->sum('commission_earned'),
                'sales_bonus' => (int) collect($payrollRows)->sum('sales_bonus'),
                'performance_bonus' => (int) collect($payrollRows)->sum('performance_bonus'),
                'commission_due' => (int) collect($payrollRows)->sum('commission_due'),
            ],
            'activeCount' => User::query()->whereIn('user_type', $this->listedRoles())->where('active', true)->count(),
            'inactiveCount' => User::query()->whereIn('user_type', $this->listedRoles())->where('active', false)->count(),
        ]);
    }

    private function selectedMonth(Request $request): Carbon
    {
        $value = (string) $request->query('month', '');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfDay();
        }

        return now()->startOfMonth()->startOfDay();
    }

    /**
     * Salary due for the month and unpaid commissions (managers' delivered-sales
     * bonus and daily performance bonuses added to salary), per employee id.
     *
     * @param  array<int, int>  $employeeIds
     * @return array<int, array<string, int|null>>
     */
    private function payrollRows(array $employeeIds, Carbon $month): array
    {
        if ($employeeIds === []) {
            return [];
        }

        $profiles = EmployeeProfile::query()->whereIn('user_id', $employeeIds)->get()->keyBy('user_id');
        $periods = EmployeePayrollPeriod::query()->whereIn('user_id', $employeeIds)
            ->whereDate('period_start', $month->toDateString())->get()->keyBy('user_id');
        // A month is paid during the following month: the payments recorded on
        // the next month's payroll period (e.g. on the 1st of January) pay the
        // salary and bonuses of this month.
        $paymentPeriods = EmployeePayrollPeriod::query()->whereIn('user_id', $employeeIds)
            ->whereDate('period_start', $month->copy()->addMonthNoOverflow()->toDateString())->get()->keyBy('user_id');
        $paidNextMonth = $paymentPeriods->isEmpty() ? collect() : DB::table('employee_payroll_payments')
            ->whereIn('period_id', $paymentPeriods->pluck('id'))->where('kind', 'salary')
            ->groupBy('period_id')->pluck(DB::raw('SUM(amount)'), 'period_id');
        // A salary advance taken during the month is an advance on that month's salary.
        $advancesInMonth = FinanceStaffAdvance::query()->active()->whereIn('user_id', $employeeIds)
            ->where('advance_type', 'salary_advance')
            ->whereBetween('granted_on', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->groupBy('user_id')->pluck(DB::raw('SUM(amount)'), 'user_id');

        $bonusService = app(EmployeeSalesBonusService::class);
        $managers = User::query()->with('employeeProfile')->whereIn('id', $employeeIds)
            ->where('user_type', User::ROLE_MANAGER)->get()->keyBy('id');
        $dailyBonuses = DB::table('employee_daily_bonus_requests')->whereIn('employee_id', $employeeIds)
            ->where('payout_method', 'salary')->where('status', 'added_to_salary')
            ->whereBetween('bonus_date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->groupBy('employee_id')->pluck(DB::raw('SUM(amount)'), 'employee_id');

        // Lateness, absences, validated overtime and the attendance prize change the month's salary.
        $attendance = app(\App\Services\AttendanceService::class);
        $attendanceRows = $attendance->settings()->enabled_since
            ? $attendance->monthSummaries(User::query()->with('employeeProfile')->whereIn('id', $employeeIds)->get(), $month)
            : [];

        $rows = [];
        foreach ($employeeIds as $id) {
            $profile = $profiles->get($id);
            $period = $periods->get($id);
            $salary = null;
            if ($period) {
                // The month's own salary, without balances carried in from earlier months.
                $salary = max(0, (int) $period->salary_amount - (int) $period->carry_forward_in);
            } elseif ($profile?->monthly_salary && $profile->salary_effective_from && $profile->salary_effective_from->copy()->startOfMonth()->lte($month)) {
                $salary = (int) $profile->monthly_salary;
            }

            $presence = $attendanceRows[$id] ?? null;
            $presenceAdjustment = $presence && $presence['subject'] ? (int) $presence['adjustment'] : 0;
            $baseSalary = $salary;
            if ($salary !== null) {
                $salary = max(0, $salary + $presenceAdjustment);
            } elseif ($presenceAdjustment > 0) {
                $salary = $presenceAdjustment;
            }

            $paymentPeriod = $paymentPeriods->get($id);
            $received = (int) ($advancesInMonth[$id] ?? 0) + ($paymentPeriod ? (int) ($paidNextMonth[$paymentPeriod->id] ?? 0) : 0);
            $salaryPaid = $salary === null ? 0 : min($salary, $received);
            $salaryAdvanced = $salary === null ? 0 : min($salary, (int) ($advancesInMonth[$id] ?? 0));

            // Commissions = sales bonus on delivered orders (shop managers and
            // the Big Manager) + daily performance bonuses added to the salary.
            $manager = $managers->get($id);
            $salesBonus = $manager ? (int) $bonusService->calculate($manager, $month)['amount'] : 0;
            $performanceBonus = (int) ($dailyBonuses[$id] ?? 0);
            $commissionEarned = $salesBonus + $performanceBonus;
            // What the payments give beyond the salary goes to these bonuses.
            $commissionPaid = min($commissionEarned, max(0, $received - (int) ($salary ?? 0)));

            $rows[$id] = [
                'salary' => $salary,
                'base_salary' => $baseSalary,
                'presence_adjustment' => $presenceAdjustment,
                'presence' => $presence && $presence['subject'] ? $presence : null,
                'salary_paid' => $salaryPaid,
                'salary_advanced' => $salaryAdvanced,
                'salary_remaining' => $salary === null ? 0 : max(0, $salary - $salaryPaid),
                'is_manager' => $manager !== null,
                'sales_bonus' => $salesBonus,
                'performance_bonus' => $performanceBonus,
                'commission_earned' => $commissionEarned,
                'commission_paid' => $commissionPaid,
                'commission_due' => max(0, $commissionEarned - $commissionPaid),
            ];
        }

        return $rows;
    }

    public function show(User $employee): View
    {
        $this->ensureEmployee($employee);
        $employee->load(['employeeProfile', 'primaryStockLocation:id,name', 'responsibleStockLocations:id,name,responsible_user_id']);

        return view('employees.show', ['employee' => $employee, 'roleLabel' => $this->roleLabels()[$employee->user_type]]);
    }

    public function edit(User $employee): View
    {
        $this->ensureEmployee($employee);
        $employee->load(['employeeProfile', 'primaryStockLocation:id,name', 'responsibleStockLocations:id,name,responsible_user_id']);

        return view('employees.edit', [
            'employee' => $employee,
            'shopLocations' => StockLocation::query()->where('type', 'shop')->where('is_active', true)
                ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $this->ensureEmployee($employee);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', Rule::unique('users', 'phone')->ignore($employee->id)],
            'adresse' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:160'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:120'],
            'hired_on' => ['nullable', 'date', 'before_or_equal:today'],
            'monthly_salary' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'salary_effective_from' => ['nullable', 'required_with:monthly_salary', 'date_format:Y-m'],
            'attendance_required' => ['nullable', Rule::in(['default', '1', '0'])],
            'work_site' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'primary_stock_location_id' => [Rule::requiredIf(! $employee->isAdmin()), 'nullable', 'integer', Rule::exists('stock_locations', 'id')->where(fn ($query) => $query->where('type', 'shop')->where('is_active', true)->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%']))],
        ]);

        $profile = EmployeeProfile::query()->firstOrNew(['user_id' => $employee->id]);
        $salaryBefore = [
            'monthly_salary' => $profile->monthly_salary,
            'salary_effective_from' => $profile->salary_effective_from?->toDateString(),
        ];

        $employee->update(collect($data)->only([
            'name', 'phone', 'adresse', 'emergency_contact_name', 'emergency_contact_phone',
            'primary_stock_location_id',
        ])->all());

        $profile->fill(collect($data)->only([
            'job_title', 'department', 'hired_on', 'monthly_salary', 'salary_effective_from', 'work_site', 'notes',
        ])->all());
        if (array_key_exists('attendance_required', $data)) {
            $profile->attendance_required = match ($data['attendance_required']) {
                '1' => true,
                '0' => false,
                default => null,
            };
        }
        $profile->save();

        $salaryAfter = [
            'monthly_salary' => $profile->monthly_salary,
            'salary_effective_from' => $profile->salary_effective_from?->toDateString(),
        ];
        if ($salaryBefore !== $salaryAfter) {
            FinanceAuditEvent::query()->create([
                'subject_type' => 'EmployeeProfile',
                'subject_id' => $profile->id,
                'action' => 'employee_salary_updated',
                'before_values' => $salaryBefore,
                'after_values' => $salaryAfter,
                'reason' => 'Mise à jour du salaire convenu de '.$employee->name,
                'user_id' => $request->user()->id,
                'created_at' => now(),
            ]);
        }

        return redirect()->route('employees.show', $employee->employeeProfile->tracking_id)->with('success', 'Dossier employé enregistré.');
    }

    private function ensureEmployee(User $user): void
    {
        abort_unless(in_array($user->user_type, self::EMPLOYEE_ROLES, true), 404);
    }

    /** @return array<int, string> */
    private function listedRoles(): array
    {
        return array_values(array_diff(self::EMPLOYEE_ROLES, self::LIST_HIDDEN_ROLES));
    }

    private function roleLabels(): array
    {
        return [
            User::ROLE_ADMIN => 'Administrateur',
            User::ROLE_CALL_CENTER => 'SAV',
            User::ROLE_SALES => 'Vendeur',
            User::ROLE_MANAGER => 'Manager',
            User::ROLE_SECRETARY => 'Secrétaire',
            User::ROLE_LIVREUR => 'Livreur',
            User::ROLE_CASHIER => 'Caissier',
            User::ROLE_ACCOUNTANT => 'Comptable',
            User::ROLE_COMMERCIAL_MANAGER => 'Responsable commercial',
            User::ROLE_IT => 'Informaticien / ingénieur informatique',
            User::ROLE_GRAPHIC_DESIGNER => 'Infographiste',
            User::ROLE_VIDEOGRAPHER => 'Vidéaste',
        ];
    }
}
