<?php

namespace App\Http\Controllers;

use App\Models\Commission;
use App\Models\EmployeePayrollPeriod;
use App\Models\EmployeeProfile;
use App\Models\FinanceCommissionSettlement;
use App\Models\FinanceExpenseRequest;
use App\Models\FinanceStaffAdvance;
use App\Models\FinanceAuditEvent;
use App\Models\User;
use App\Models\StockLocation;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeCrmController extends Controller
{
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
        $query = User::query()->with(['employeeProfile', 'primaryStockLocation:id,name', 'responsibleStockLocations:id,name,responsible_user_id'])->whereIn('user_type', self::EMPLOYEE_ROLES)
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
            'roles' => $this->roleLabels(),
            'filters' => $request->only(['q', 'role', 'status', 'month']),
            'month' => $month,
            'payrollRows' => $payrollRows,
            'payrollTotals' => [
                'salary' => (int) collect($payrollRows)->sum('salary'),
                'salary_remaining' => (int) collect($payrollRows)->sum('salary_remaining'),
                'salaried' => collect($payrollRows)->whereNotNull('salary')->count(),
                'commission_due' => (int) collect($payrollRows)->sum('commission_due'),
                'commission_pending' => (int) collect($payrollRows)->sum('commission_pending'),
                'with_commission' => collect($payrollRows)->where('commission_due', '>', 0)->count(),
            ],
            'activeCount' => User::query()->whereIn('user_type', self::EMPLOYEE_ROLES)->where('active', true)->count(),
            'inactiveCount' => User::query()->whereIn('user_type', self::EMPLOYEE_ROLES)->where('active', false)->count(),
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
     * Salary due for the month and unpaid commissions, per employee id.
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
        $periodIds = $periods->pluck('id')->all();
        $paidByPeriod = $periodIds === [] ? collect() : DB::table('employee_payroll_payments')->whereIn('period_id', $periodIds)
            ->where('kind', 'salary')->groupBy('period_id')->pluck(DB::raw('SUM(amount)'), 'period_id');
        $advancedByPeriod = $periodIds === [] ? collect() : FinanceStaffAdvance::query()->active()->whereIn('payroll_period_id', $periodIds)
            ->where('advance_type', 'salary_advance')->groupBy('payroll_period_id')->pluck(DB::raw('SUM(amount)'), 'payroll_period_id');

        $accrued = Commission::query()->whereIn('user_id', array_map('strval', $employeeIds))
            ->groupBy('user_id')->pluck(DB::raw('SUM(amount)'), 'user_id');
        $settled = FinanceCommissionSettlement::query()->whereIn('user_id', $employeeIds)
            ->groupBy('user_id')->pluck(DB::raw('SUM(amount)'), 'user_id');
        $pending = FinanceExpenseRequest::query()->whereIn('commission_user_id', $employeeIds)
            ->whereIn('status', ['awaiting_finance', 'awaiting_director', 'authorized_to_pay', 'partially_paid'])
            ->groupBy('commission_user_id')->pluck(DB::raw('SUM(amount - paid_amount)'), 'commission_user_id');

        $rows = [];
        foreach ($employeeIds as $id) {
            $profile = $profiles->get($id);
            $period = $periods->get($id);
            $salary = null;
            if ($period) {
                $salary = (int) $period->salary_amount;
            } elseif ($profile?->monthly_salary && $profile->salary_effective_from && $profile->salary_effective_from->copy()->startOfMonth()->lte($month)) {
                $salary = (int) $profile->monthly_salary;
            }
            $salaryPaid = $period ? (int) ($paidByPeriod[$period->id] ?? 0) + (int) ($advancedByPeriod[$period->id] ?? 0) : 0;
            $commissionPending = max(0, (int) ($pending[$id] ?? 0));
            $commissionDue = max(0, (int) ($accrued[(string) $id] ?? $accrued[$id] ?? 0) - (int) ($settled[$id] ?? 0) - $commissionPending);

            $rows[$id] = [
                'salary' => $salary,
                'salary_paid' => $salary === null ? 0 : min($salary, $salaryPaid),
                'salary_remaining' => $salary === null ? 0 : max(0, $salary - $salaryPaid - (int) ($period?->carried_forward_out ?? 0)),
                'commission_due' => $commissionDue,
                'commission_pending' => $commissionPending,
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
