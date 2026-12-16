<?php

namespace App\Services;

use App\Models\Orders\Order;
use App\Models\StockLocation;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DailyShopPerformanceBonusService
{
    public const DAILY_TARGET = 536000;
    public const MONTHLY_TARGET = 15000000;

    public function employeeSnapshot(User $employee, CarbonInterface $date, bool $refresh = true): array
    {
        $day = Carbon::parse($date)->toDateString();
        $shops = $this->shopsForEmployee($employee);
        if ($refresh) {
            foreach ($shops as $shop) {
                $this->refreshShopDay($shop, $day);
            }
        }
        $monthlySales = (int) $shops->sum(fn (StockLocation $shop): int => $this->deliveredSalesForPeriod(
            $shop,
            Carbon::parse($day)->startOfMonth()->toDateString(),
            $day,
        ));

        $rows = DB::table('employee_daily_shop_bonuses as b')
            ->join('stock_locations as l', 'l.id', '=', 'b.shop_location_id')
            ->where('b.employee_id', $employee->id)
            ->whereDate('b.bonus_date', $day)
            ->whereIn('b.shop_location_id', $shops->pluck('id'))
            ->orderBy('l.name')
            ->get(['l.id as shop_id', 'l.name as shop_name', 'b.daily_target', 'b.sales_total', 'b.bonus_amount', 'b.target_reached']);

        $shopsData = $rows->map(function ($row): array {
            $target = (int) $row->daily_target;
            $sales = (int) $row->sales_total;

            return [
                'shop_id' => (int) $row->shop_id,
                'shop_name' => $row->shop_name,
                'target' => $target,
                'sales' => $sales,
                'remaining' => max(0, $target - $sales),
                'progress' => $target > 0 ? min(100, round($sales / $target * 100, 1)) : 0,
                'reached' => (bool) $row->target_reached,
                'bonus' => (int) $row->bonus_amount,
            ];
        });

        return [
            'date' => $day,
            'shops' => $shopsData,
            'sales' => (int) $shopsData->sum('sales'),
            'target' => (int) $shopsData->sum('target'),
            'remaining' => (int) $shopsData->sum('remaining'),
            'progress' => $shopsData->sum('target') > 0 ? min(100, round($shopsData->sum('sales') / $shopsData->sum('target') * 100, 1)) : 0,
            'bonus' => (int) $shopsData->sum('bonus'),
            'monthly_sales' => $monthlySales,
            'monthly_target' => self::MONTHLY_TARGET,
            'monthly_remaining' => max(0, self::MONTHLY_TARGET - $monthlySales),
            'monthly_progress' => min(100, round($monthlySales / self::MONTHLY_TARGET * 100, 1)),
        ];
    }

    public function employeeMonthHistory(User $employee, CarbonInterface $month): Collection
    {
        $from = Carbon::parse($month)->startOfMonth()->toDateString();
        $to = Carbon::parse($month)->endOfMonth()->toDateString();
        $shops = $this->shopsForEmployee($employee);

        if ($shops->isEmpty()) {
            return collect();
        }

        return DB::table('employee_daily_shop_bonuses as b')
            ->join('stock_locations as l', 'l.id', '=', 'b.shop_location_id')
            ->where('b.employee_id', $employee->id)
            ->whereIn('b.shop_location_id', $shops->pluck('id'))
            ->whereBetween('b.bonus_date', [$from, $to])
            ->groupBy('b.bonus_date')
            ->orderByDesc('b.bonus_date')
            ->get([
                'b.bonus_date',
                DB::raw('SUM(b.sales_total) as sales_total'),
                DB::raw('SUM(b.daily_target) as daily_target'),
                DB::raw('SUM(b.bonus_amount) as bonus_amount'),
                DB::raw('MAX(b.target_reached) as target_reached'),
                DB::raw('GROUP_CONCAT(DISTINCT l.name ORDER BY l.name SEPARATOR ", ") as shops'),
            ]);
    }

    public function refreshShopDay(StockLocation $shop, string $date): void
    {
        $sales = $this->deliveredSalesForPeriod($shop, $date, $date);

        $targetReached = $sales >= self::DAILY_TARGET;
        $employees = User::query()
            ->whereIn('user_type', [User::ROLE_MANAGER, User::ROLE_SECRETARY, User::ROLE_CALL_CENTER])
            ->where('active', true)
            ->with('employeeProfile')
            ->get();
        $resolver = app(ShopSalesLocationResolver::class);
        $now = now();

        foreach ($employees as $employee) {
            $bigManager = $employee->user_type === User::ROLE_MANAGER && $this->isBigManager($employee);
            if ((int) $resolver->forUser($employee, false)?->id !== (int) $shop->id) {
                continue;
            }

            $rate = $employee->user_type === User::ROLE_MANAGER
                ? ($bigManager ? 100 : 50)
                : 25;
            $bonus = $targetReached ? (int) round($sales * $rate / 10000) : 0;

            DB::table('employee_daily_shop_bonuses')->upsert([[
                    'shop_location_id' => $shop->id,
                    'employee_id' => $employee->id,
                    'bonus_date' => $date,
                    'daily_target' => self::DAILY_TARGET,
                    'sales_total' => $sales,
                    'bonus_rate_basis_points' => $rate,
                    'bonus_amount' => $bonus,
                    'target_reached' => $targetReached,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]], ['shop_location_id', 'employee_id', 'bonus_date'], [
                    'daily_target', 'sales_total', 'bonus_rate_basis_points', 'bonus_amount', 'target_reached', 'updated_at',
                ]);
        }
    }

    public function deliveredSalesForPeriod(StockLocation $shop, string $from, string $to): int
    {
        $locationIds = StockLocation::query()
            ->where('is_active', true)
            ->where(function ($query) use ($shop): void {
                $query->whereKey($shop->id)->orWhere('parent_location_id', $shop->id);
            })
            ->pluck('id');

        return (int) round((float) Order::query()
            ->where('status', 'delivered')->where('brouillon', 1)->where('is_wholesale', false)
            ->whereNotNull('delivered_at')->whereDate('delivered_at', '>=', $from)->whereDate('delivered_at', '<=', $to)
            ->whereExists(function ($movements) use ($locationIds): void {
                $movements->selectRaw('1')->from('stock_movements as sm')
                    ->join('stock_movement_lines as sml', 'sml.movement_id', '=', 'sm.id')
                    ->whereColumn('sm.order_id', 'orders.id')->where('sm.status', 'posted')
                    ->where('sm.source_type', 'order_delivery')->whereIn('sml.location_id', $locationIds);
            })->sum('total'));
    }

    /**
     * Past days with a recorded bonus for which the employee has not made a
     * valid payout choice yet (no request, or a rejected/cancelled one).
     */
    public function employeeUnclaimedBonusDays(User $employee, CarbonInterface $today, int $lookbackDays = 60): Collection
    {
        $day = Carbon::parse($today)->toDateString();
        $from = Carbon::parse($today)->subDays($lookbackDays)->toDateString();

        return DB::table('employee_daily_shop_bonuses as b')
            ->join('stock_locations as l', 'l.id', '=', 'b.shop_location_id')
            ->where('b.employee_id', $employee->id)
            ->where('b.bonus_date', '>=', $from)
            ->where('b.bonus_date', '<', $day)
            ->whereNotExists(function ($requests) use ($employee): void {
                $requests->selectRaw('1')->from('employee_daily_bonus_requests as r')
                    ->where('r.employee_id', $employee->id)
                    ->whereColumn('r.bonus_date', 'b.bonus_date')
                    ->whereNotIn('r.status', ['rejected', 'cancelled']);
            })
            ->groupBy('b.bonus_date')
            ->havingRaw('SUM(b.bonus_amount) > 0')
            ->orderByDesc('b.bonus_date')
            ->get([
                'b.bonus_date',
                DB::raw('SUM(b.bonus_amount) as bonus_amount'),
                DB::raw('GROUP_CONCAT(DISTINCT l.name ORDER BY l.name SEPARATOR ", ") as shops'),
            ]);
    }

    /** Bonus already recorded for a closed day (no recalculation). */
    public function employeeRecordedBonusForDay(User $employee, string $day): int
    {
        return (int) DB::table('employee_daily_shop_bonuses')
            ->where('employee_id', $employee->id)
            ->whereDate('bonus_date', $day)
            ->sum('bonus_amount');
    }

    public function isBigManager(User $employee): bool
    {
        $title = Str::lower(Str::ascii((string) $employee->employeeProfile?->job_title));

        return Str::contains($title, 'big manager');
    }

    private function shopsForEmployee(User $employee): Collection
    {
        $shop = app(ShopSalesLocationResolver::class)->forUser($employee, false);

        return $shop ? collect([$shop]) : collect();
    }
}
