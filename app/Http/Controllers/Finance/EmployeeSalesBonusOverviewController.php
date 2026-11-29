<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\EmployeePayrollPeriod;
use App\Models\User;
use App\Services\EmployeeSalesBonusService;
use App\Services\ShopSalesLocationResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class EmployeeSalesBonusOverviewController extends Controller
{
    public function index(Request $request, EmployeeSalesBonusService $bonusService, ShopSalesLocationResolver $locations): View|RedirectResponse
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('!Y-m', $data['month'] ?? now()->format('Y-m'))->startOfMonth();
        $minimumMonth = Carbon::parse(EmployeeSalesBonusService::BONUS_START_DATE)->startOfMonth();

        if ($month->lt($minimumMonth)) {
            return redirect()->route('finance.responsible-bonuses.index', ['month' => $minimumMonth->format('Y-m')])
                ->with('info', 'Le suivi des primes des responsables commence le 1er novembre 2026.');
        }

        $managers = User::query()
            ->where('user_type', User::ROLE_MANAGER)
            ->with('employeeProfile')
            ->orderBy('name')
            ->get();

        $periods = EmployeePayrollPeriod::query()
            ->whereIn('user_id', $managers->modelKeys())
            ->whereDate('period_start', $month->toDateString())
            ->get()
            ->keyBy('user_id');

        $rows = $managers->map(function (User $manager) use ($bonusService, $locations, $month, $periods): array {
            $calculation = $bonusService->calculate($manager, $month);
            $isBigManager = $bonusService->isBigManager($manager);
            $shop = $isBigManager ? null : $locations->forUser($manager, false);
            $period = $periods->get($manager->id);
            if ($period) {
                $bonusService->refreshPeriod($period);
            }
            $paid = (int) ($period?->sales_bonus_paid ?? 0);
            $earned = (int) $calculation['amount'];

            return [
                'employee' => $manager,
                'profile' => $isBigManager ? 'Big Manager' : 'Responsable boutique',
                'scope' => $isBigManager ? 'Toutes les boutiques' : ($shop?->name ?? 'Boutique non rattachée'),
                'sales_count' => (int) $calculation['sales_count'],
                'sales_total' => (int) $calculation['sales_total'],
                'earned' => $earned,
                'paid' => $paid,
                'remaining' => max(0, $earned - $paid),
                'payroll_period' => $period,
            ];
        });

        $totals = [
            'managers' => $rows->count(),
            'earned' => (int) $rows->sum('earned'),
            'paid' => (int) $rows->sum('paid'),
            'remaining' => (int) $rows->sum('remaining'),
        ];

        return view('finance.responsible-bonuses.index', compact('month', 'rows', 'totals'));
    }
}
