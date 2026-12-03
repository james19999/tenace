<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\StockLocation;
use App\Services\DailyShopPerformanceBonusService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShopDailyPerformanceController extends Controller
{
    public function index(Request $request, DailyShopPerformanceBonusService $bonuses): View
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $date = Carbon::parse($filters['date'] ?? now()->toDateString())->startOfDay();
        $month = Carbon::createFromFormat('!Y-m', $filters['month'] ?? $date->format('Y-m'))->startOfMonth();
        $shops = StockLocation::query()->where('type', 'shop')->where('is_active', true)->orderBy('name')->get();

        foreach ($shops as $shop) {
            $bonuses->refreshShopDay($shop, $date->toDateString());
            $monthLastDate = $month->copy()->endOfMonth()->min(now()->startOfDay());
            for ($day = $month->copy(); $day->lte($monthLastDate); $day->addDay()) {
                if ($day->toDateString() !== $date->toDateString()) {
                    $bonuses->refreshShopDay($shop, $day->toDateString());
                }
            }
        }

        $daily = DB::table('employee_daily_shop_bonuses as b')
            ->join('stock_locations as l', 'l.id', '=', 'b.shop_location_id')
            ->whereDate('b.bonus_date', $date->toDateString())
            ->groupBy('l.id', 'l.name')
            ->orderBy('l.name')
            ->get([
                'l.id as shop_id', 'l.name as shop_name',
                DB::raw('MAX(b.daily_target) as daily_target'),
                DB::raw('MAX(b.sales_total) as sales_total'),
                DB::raw('SUM(b.bonus_amount) as bonus_total'),
                DB::raw('MAX(b.target_reached) as target_reached'),
            ]);

        $beneficiaries = DB::table('employee_daily_shop_bonuses as b')
            ->join('users as u', 'u.id', '=', 'b.employee_id')
            ->leftJoin('employee_profiles as ep', 'ep.user_id', '=', 'u.id')
            ->join('stock_locations as l', 'l.id', '=', 'b.shop_location_id')
            ->whereDate('b.bonus_date', $date->toDateString())
            ->orderBy('l.name')->orderBy('u.name')
            ->get(['l.name as shop_name', 'u.name as employee_name', 'u.user_type', 'ep.job_title', 'b.bonus_amount', 'b.target_reached']);

        $history = DB::table('employee_daily_shop_bonuses as b')
            ->join('stock_locations as l', 'l.id', '=', 'b.shop_location_id')
            ->whereBetween('b.bonus_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->groupBy('b.bonus_date', 'l.id', 'l.name')
            ->orderByDesc('b.bonus_date')->orderBy('l.name')
            ->get([
                'b.bonus_date', 'l.name as shop_name',
                DB::raw('MAX(b.sales_total) as sales_total'),
                DB::raw('MAX(b.daily_target) as daily_target'),
                DB::raw('SUM(b.bonus_amount) as bonus_total'),
                DB::raw('MAX(b.target_reached) as target_reached'),
            ]);

        return view('finance.shop-daily-performance', compact('date', 'month', 'daily', 'beneficiaries', 'history'));
    }
}
