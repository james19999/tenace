<?php

namespace App\Services\Reports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * « Rapport général de l'année » : recettes (commandes livrées, même règle
 * que l'audit des ventes), produits vendus et dépenses de l'année.
 */
class AnnualReportService
{
    public function __construct(private ExpenseReportService $expenses)
    {
    }

    /** Years that have at least one delivered order or one cash movement. */
    public function availableYears(): array
    {
        $years = collect();
        foreach ([['orders', 'delivered_at'], ['finance_cash_movements', 'occurred_at']] as [$table, $column]) {
            $bounds = DB::table($table)->whereNotNull($column)->selectRaw("MIN($column) as first_at, MAX($column) as last_at")->first();
            if ($bounds?->first_at) {
                $years = $years->merge(range((int) Carbon::parse($bounds->first_at)->year, (int) Carbon::parse($bounds->last_at)->year));
            }
        }
        $years->push((int) now()->year);

        return $years->unique()->sortDesc()->values()->all();
    }

    public function build(int $year, string $channel = 'all'): array
    {
        $from = Carbon::create($year, 1, 1)->startOfDay();
        $to = Carbon::create($year, 12, 31)->endOfDay();

        $salesByMonth = $this->salesByMonth($year, $channel);
        $revenue = (int) $salesByMonth->sum('revenue');
        $orders = (int) $salesByMonth->sum('orders');
        $products = $this->products($year, $channel);
        $expenses = $this->expenses->build($from, $to);
        $previousRevenue = $this->revenue($year - 1, $channel);

        $months = collect(range(1, 12))->map(function (int $month) use ($salesByMonth, $expenses, $year) {
            $sales = $salesByMonth->firstWhere('month', $month);
            $spent = (int) ($expenses['by_month']->firstWhere('key', sprintf('%04d-%02d', $year, $month))->amount ?? 0);

            return (object) [
                'month' => $month,
                'label' => ExpenseReportService::MONTHS_SHORT[$month],
                'long_label' => ExpenseReportService::MONTHS[$month],
                'orders' => (int) ($sales->orders ?? 0),
                'revenue' => (int) ($sales->revenue ?? 0),
                'shop_revenue' => (int) ($sales->shop_revenue ?? 0),
                'wholesale_revenue' => (int) ($sales->wholesale_revenue ?? 0),
                'expenses' => $spent,
                'balance' => (int) ($sales->revenue ?? 0) - $spent,
            ];
        });

        $bestMonth = $months->sortByDesc('revenue')->first();

        return [
            'year' => $year,
            'channel' => $channel,
            'channel_label' => self::channelLabel($channel),
            'from' => $from,
            'to' => $to,
            'revenue' => $revenue,
            'shop_revenue' => (int) $salesByMonth->sum('shop_revenue'),
            'wholesale_revenue' => (int) $salesByMonth->sum('wholesale_revenue'),
            'orders' => $orders,
            'average_basket' => $orders > 0 ? (int) round($revenue / $orders) : 0,
            'previous_revenue' => $previousRevenue,
            'growth' => $previousRevenue > 0 ? round(($revenue - $previousRevenue) / $previousRevenue * 100, 1) : null,
            'units' => (int) $products->sum('qty'),
            'products_amount' => (int) $products->sum('amount'),
            'product_count' => $products->count(),
            'products' => $products,
            'top_products' => $products->take(10)->values(),
            'months' => $months,
            'best_month' => $bestMonth && $bestMonth->revenue > 0 ? $bestMonth : null,
            'expenses' => $expenses,
            'balance' => $revenue - $expenses['net_total'],
        ];
    }

    public static function channelLabel(string $channel): string
    {
        return ['shop' => 'Ventes boutiques', 'wholesale' => 'Ventes grossistes'][$channel] ?? 'Tous les canaux de vente';
    }

    private function deliveredOrders(int $year, string $channel)
    {
        return DB::table('orders')
            ->where('status', 'delivered')
            ->whereBetween('delivered_at', [Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay()])
            ->when($channel !== 'all', fn ($query) => $query->where('is_wholesale', $channel === 'wholesale'));
    }

    private function revenue(int $year, string $channel): int
    {
        return (int) $this->deliveredOrders($year, $channel)
            ->selectRaw('COALESCE(SUM(CASE WHEN is_wholesale = 1 THEN subtotal ELSE total END), 0) as revenue')
            ->value('revenue');
    }

    private function salesByMonth(int $year, string $channel): Collection
    {
        $month = $this->monthExpression('delivered_at');

        return $this->deliveredOrders($year, $channel)
            ->selectRaw("$month as month")
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_wholesale = 1 THEN subtotal ELSE total END), 0) as revenue')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_wholesale = 1 THEN 0 ELSE total END), 0) as shop_revenue')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_wholesale = 1 THEN subtotal ELSE 0 END), 0) as wholesale_revenue')
            ->groupByRaw($month)
            ->get()
            ->map(fn ($row) => (object) [
                'month' => (int) $row->month,
                'orders' => (int) $row->orders,
                'revenue' => (int) $row->revenue,
                'shop_revenue' => (int) $row->shop_revenue,
                'wholesale_revenue' => (int) $row->wholesale_revenue,
            ]);
    }

    /** Every product sold over the year, most sold first. */
    private function products(int $year, string $channel): Collection
    {
        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', 'delivered')
            ->whereBetween('orders.delivered_at', [Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay()])
            ->when($channel !== 'all', fn ($query) => $query->where('orders.is_wholesale', $channel === 'wholesale'))
            ->groupBy('products.id', 'products.name')
            ->select('products.id', 'products.name')
            ->selectRaw('SUM(order_items.quantity) as qty')
            ->selectRaw('SUM(order_items.quantity * order_items.price) as amount')
            ->selectRaw('COUNT(DISTINCT orders.id) as orders')
            ->orderByDesc('qty')
            ->get();
        $totalQty = max(1, (int) $rows->sum('qty'));

        return $rows->values()->map(fn ($row, int $index) => (object) [
            'rank' => $index + 1,
            'id' => (int) $row->id,
            'name' => $row->name,
            'qty' => (int) $row->qty,
            'amount' => (int) $row->amount,
            'orders' => (int) $row->orders,
            'average_price' => (int) $row->qty > 0 ? (int) round($row->amount / $row->qty) : 0,
            'share' => round((int) $row->qty / $totalQty * 100, 1),
        ]);
    }

    private function monthExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', $column) AS INTEGER)"
            : "MONTH($column)";
    }
}
