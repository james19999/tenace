<?php

namespace App\Services;

use App\Models\FinanceCashCompartmentEntry;
use App\Models\FinanceCashRemittance;
use App\Models\FinanceExpensePayment;
use App\Models\FinanceExpenseRequest;
use App\Models\Orders\Order;
use App\Models\StockLocation;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Résumé d'une journée pour le DG : ventes livrées par boutique, dépenses
 * validées et payées, argent remis par les boutiques et état des compartiments.
 */
class DirectorDailySummaryService
{
    public function __construct(
        private readonly DailyShopPerformanceBonusService $performance,
        private readonly FinanceCashCompartmentsService $compartments,
        private readonly FinanceCashLedgerService $ledger,
    ) {
    }

    public function build(CarbonInterface $date): array
    {
        $day = Carbon::parse($date)->toDateString();

        $wholesaleId = (int) (app(StockModuleSettingsService::class)->rules()['wholesale_sales_location_id'] ?? 0);
        $shops = StockLocation::query()->where('type', 'shop')->where('is_active', true)
            ->when($wholesaleId > 0, fn ($query) => $query->whereKeyNot($wholesaleId))
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])
            ->orderBy('name')->get(['id', 'name', 'code']);
        $target = DailyShopPerformanceBonusService::DAILY_TARGET;
        $sales = $shops->map(function (StockLocation $shop) use ($day, $target): array {
            $amount = $this->performance->deliveredSalesForPeriod($shop, $day, $day);

            return [
                'name' => $shop->name,
                'amount' => $amount,
                'target' => $target,
                'progress' => $target > 0 ? min(100, round($amount / $target * 100, 1)) : 0,
                'reached' => $amount >= $target,
            ];
        })->sortByDesc('amount')->values();

        $wholesaleOrders = Order::query()->where('status', 'delivered')->where('is_wholesale', true)
            ->whereNotNull('delivered_at')->whereDate('delivered_at', $day);
        $wholesale = ['amount' => (int) round((float) (clone $wholesaleOrders)->sum('total')), 'count' => (clone $wholesaleOrders)->count()];

        $validated = FinanceExpenseRequest::query()->with(['location:id,name', 'requester:id,name', 'compartment:id,name'])
            ->whereIn('status', ['authorized_to_pay', 'partially_paid', 'paid'])
            ->whereRaw('DATE(COALESCE(director_decided_at, finance_reviewed_at, submitted_at)) = ?', [$day])
            ->orderByDesc('amount')->get();
        $payments = FinanceExpensePayment::query()->with(['expense:id,reference,category_name,description,beneficiary', 'expense.compartment:id,name'])
            ->whereDate('paid_at', $day)->orderByDesc('amount')->get();
        $awaitingDirector = FinanceExpenseRequest::query()->where('status', 'awaiting_director');

        $received = FinanceCashRemittance::query()->with('location:id,name')
            ->whereIn('status', ['received', 'discrepancy_open', 'closed'])->whereDate('received_at', $day)
            ->orderBy('stock_location_id')->get();
        $pendingRemittances = FinanceCashRemittance::query()->with('location:id,name')
            ->whereIn('status', ['awaiting_collector', 'in_transit'])->orderBy('created_at')->get();

        $compartmentSummary = $this->compartments->summary($this->ledger);
        $todayMoves = FinanceCashCompartmentEntry::query()->whereDate('occurred_at', $day)
            ->selectRaw("compartment_id, SUM(CASE WHEN entry_type='allocation' THEN amount ELSE 0 END) as received, SUM(CASE WHEN entry_type<>'allocation' THEN amount ELSE 0 END) as spent")
            ->groupBy('compartment_id')->get()->keyBy('compartment_id');
        $compartmentSummary['compartments']->each(function ($compartment) use ($todayMoves): void {
            $compartment->today_in = (int) ($todayMoves->get($compartment->id)->received ?? 0);
            $compartment->today_out = (int) ($todayMoves->get($compartment->id)->spent ?? 0);
        });

        return [
            'date' => Carbon::parse($day),
            'sales' => $sales,
            'sales_total' => (int) $sales->sum('amount'),
            'shops_reached' => $sales->where('reached', true)->count(),
            'wholesale' => $wholesale,
            'validated_expenses' => $validated,
            'validated_total' => (int) $validated->sum('amount'),
            'payments' => $payments,
            'payments_total' => (int) $payments->sum('amount'),
            'awaiting_director_count' => (clone $awaitingDirector)->count(),
            'awaiting_director_total' => (int) (clone $awaitingDirector)->sum('amount'),
            'received_remittances' => $received,
            'received_total' => (int) $received->sum(fn ($remittance) => (int) ($remittance->received_amount ?? $remittance->handed_over_amount)),
            'pending_remittances' => $pendingRemittances,
            'pending_total' => (int) $pendingRemittances->sum('handed_over_amount'),
            'compartments' => $compartmentSummary['compartments'],
            'cash_balance' => (int) $compartmentSummary['cash_balance'],
            'unallocated_balance' => (int) $compartmentSummary['unallocated_balance'],
        ];
    }
}
