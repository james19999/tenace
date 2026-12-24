<?php

namespace App\Services;

use App\Models\EmployeePayrollPeriod;
use App\Models\EmployeePayrollPayment;
use App\Models\FinanceStaffAdvance;
use App\Models\FinanceAuditEvent;
use App\Models\Orders\Order;
use App\Models\StockLocation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class EmployeeSalesBonusService
{
    public const BONUS_START_DATE = '2026-11-01';

    /**
     * Recalculate the sales bonus from delivered orders for the payroll month.
     * Every MNG employee, Big Manager included, is paid on the delivered sales
     * of one retail shop (the TENACOS shop and its sub-locations): never on the
     * wholesale shop nor on the other shops. Only the rate differs.
     */
    public function calculate(User $employee, CarbonInterface $month): array
    {
        if ($employee->user_type !== User::ROLE_MANAGER || $month->copy()->startOfMonth()->lt(self::BONUS_START_DATE)) {
            return ['amount' => 0, 'sales_count' => 0, 'sales_total' => 0];
        }

        $bigManager = $this->isBigManager($employee);
        $shop = $this->bonusShop($employee);
        if (! $shop) {
            return ['amount' => 0, 'sales_count' => 0, 'sales_total' => 0];
        }

        $query = Order::query()
            ->where('status', 'delivered')
            ->where('brouillon', 1)
            ->whereNotNull('delivered_at')
            ->where('delivered_at', '>=', $month->copy()->startOfMonth())
            ->where('delivered_at', '<', $month->copy()->startOfMonth()->addMonth());

        $locationIds = StockLocation::query()
            ->where('is_active', true)
            ->where(function ($locations) use ($shop): void {
                $locations->whereKey($shop->id)
                    ->orWhere('parent_location_id', $shop->id);
            })
            ->pluck('id');

        $query->whereExists(function (Builder $movements) use ($locationIds): void {
            $movements->selectRaw('1')
                ->from('stock_movements as sm')
                ->join('stock_movement_lines as sml', 'sml.movement_id', '=', 'sm.id')
                ->whereColumn('sm.order_id', 'orders.id')
                ->where('sm.status', 'posted')
                ->where('sm.source_type', 'order_delivery')
                ->whereIn('sml.location_id', $locationIds);
        });

        $bonus = 0;
        $salesTotal = 0;
        $salesCount = 0;
        $query->select(['id', 'total', 'delivered_at'])->orderBy('id')->chunkById(500, function ($orders) use (&$bonus, &$salesTotal, &$salesCount, $bigManager): void {
            foreach ($orders as $order) {
                $sale = max(0, (int) round((float) $order->total));
                $weekend = $order->delivered_at->isWeekend();
                $basisPoints = $bigManager
                    ? ($weekend ? 200 : 100)
                    : ($weekend ? 100 : 50);

                $salesTotal += $sale;
                $bonus += intdiv(($sale * $basisPoints) + 5000, 10000);
                $salesCount++;
            }
        });

        return ['amount' => $bonus, 'sales_count' => $salesCount, 'sales_total' => $salesTotal];
    }

    /**
     * Shop whose sales pay the bonus. A shop manager: their own shop. The Big
     * Manager: the main retail shop (default sales shop), else the shop they
     * are attached to — never every shop, never the wholesale shop.
     */
    public function bonusShop(User $employee): ?StockLocation
    {
        $resolver = app(ShopSalesLocationResolver::class);
        if (! $this->isBigManager($employee)) {
            return $resolver->forUser($employee, false);
        }

        $defaultId = app(StockModuleSettingsService::class)->rules()['default_sales_location_id'] ?? null;
        $main = $defaultId ? StockLocation::query()->whereKey($defaultId)->where('type', 'shop')->where('is_active', true)
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])
            ->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])
            ->first() : null;

        return $main ?? $resolver->forUser($employee, false);
    }

    public function refreshPeriod(EmployeePayrollPeriod $period): int
    {
        $employee = $period->employee()->with('employeeProfile')->first();
        if ($employee && $employee->user_type !== User::ROLE_MANAGER) {
            return (int) ($period->sales_bonus_amount ?? 0);
        }
        $calculation = $employee
            ? $this->calculate($employee, $period->period_start)
            : ['amount' => 0, 'sales_count' => 0, 'sales_total' => 0];
        $previous = (int) ($period->sales_bonus_amount ?? 0);
        $previousPaid = (int) ($period->sales_bonus_paid ?? 0);
        $next = (int) $calculation['amount'];
        $receivedThroughPayroll = (int) EmployeePayrollPayment::query()
            ->where('period_id', $period->id)->sum('amount');
        $receivedAsAdvance = (int) FinanceStaffAdvance::query()->active()
            ->where('payroll_period_id', $period->id)
            ->where('advance_type', 'salary_advance')
            ->whereNull('employee_payroll_payment_id')
            ->sum('amount');
        $nextPaid = min($next, max(0, $receivedThroughPayroll + $receivedAsAdvance - (int) $period->salary_amount));

        if ($previous !== $next || $previousPaid !== $nextPaid) {
            $period->sales_bonus_amount = $next;
            $period->sales_bonus_paid = $nextPaid;
            $period->save();

            FinanceAuditEvent::query()->create([
                'subject_type' => 'EmployeePayrollPeriod',
                'subject_id' => $period->id,
                'action' => 'employee_sales_bonus_recalculated',
                'before_values' => ['sales_bonus_amount' => $previous, 'sales_bonus_paid' => $previousPaid],
                'after_values' => [
                    'sales_bonus_amount' => $next,
                    'sales_bonus_paid' => $nextPaid,
                    'sales_count' => (int) $calculation['sales_count'],
                    'sales_total' => (int) $calculation['sales_total'],
                    'period' => $period->period_start->format('Y-m'),
                ],
                'reason' => 'Recalcul automatique depuis les commandes livrées et leur emplacement de vente.',
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);
        }

        return $next;
    }

    public function isBigManager(User $employee): bool
    {
        $title = Str::lower(Str::ascii((string) $employee->employeeProfile?->job_title));

        return Str::contains($title, 'big manager');
    }
}
