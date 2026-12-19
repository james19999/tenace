<?php

namespace App\Services\Reports;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every amount that left the company over a period, read from the cash
 * ledger (finance_cash_movements): an outflow is a movement whose
 * destination is « external » and origin is an internal till.
 */
class ExpenseReportService
{
    /** Money coming back from outside that cancels an earlier outflow. */
    public const RETURN_TYPES = ['salary_advance_reversal', 'equipment_purchase_cash_return', 'staff_advance_repaid', 'year_end_reward_envelope_return'];

    public const MONTHS = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

    public const MONTHS_SHORT = [1 => 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

    /**
     * @return array{rows: Collection, returns: Collection, total: int, returns_total: int, net_total: int, count: int, by_category: Collection, by_month: Collection, by_location: Collection, largest: ?object}
     */
    public function build(CarbonInterface $from, CarbonInterface $to, ?int $locationId = null): array
    {
        $rows = $this->outflows($from, $to, $locationId);
        if (! $locationId) {
            // Expenses paid before the finance module: reports only, never the cash ledger.
            $historical = $this->historical($from, $to);
            if ($historical->isNotEmpty()) {
                $rows = $rows->concat($historical)->sortBy(fn ($row) => $row->occurred_at->format('YmdHis').'-'.($row->historical ? '0' : '1').'-'.str_pad((string) $row->id, 10, '0', STR_PAD_LEFT))->values();
            }
        }
        $returns = $this->returns($from, $to, $locationId);
        $total = (int) $rows->sum('amount');
        $returnsTotal = (int) $returns->sum('amount');

        $byCategory = $rows->groupBy('category')->map(fn (Collection $group, string $category) => (object) [
            'label' => $category,
            'count' => $group->count(),
            'amount' => (int) $group->sum('amount'),
            'share' => $total > 0 ? round($group->sum('amount') / $total * 100, 1) : 0,
        ])->sortByDesc('amount')->values();

        $byLocation = $rows->groupBy(fn ($row) => $row->historical ? 'Siège · registre historique (avant le système)' : ($row->location ?: 'Caisse générale / siège'))->map(fn (Collection $group, string $name) => (object) [
            'label' => $name,
            'count' => $group->count(),
            'amount' => (int) $group->sum('amount'),
        ])->sortByDesc('amount')->values();

        return [
            'rows' => $rows,
            'returns' => $returns,
            'total' => $total,
            'returns_total' => $returnsTotal,
            'net_total' => $total - $returnsTotal,
            'count' => $rows->count(),
            'by_category' => $byCategory,
            'by_month' => $this->byMonth($rows, $from, $to),
            'by_location' => $byLocation,
            'largest' => $rows->sortByDesc('amount')->first(),
            'historical_total' => (int) $rows->where('historical', true)->sum('amount'),
            'historical_count' => $rows->where('historical', true)->count(),
        ];
    }

    public function outflows(CarbonInterface $from, CarbonInterface $to, ?int $locationId = null): Collection
    {
        return $this->baseQuery($from, $to, $locationId)
            ->where('m.to_custody', 'external')
            ->where('m.from_custody', '<>', 'external')
            ->get()
            ->map(fn ($row) => $this->presentRow($row));
    }

    public function returns(CarbonInterface $from, CarbonInterface $to, ?int $locationId = null): Collection
    {
        return $this->baseQuery($from, $to, $locationId)
            ->where('m.from_custody', 'external')
            ->where('m.to_custody', '<>', 'external')
            ->whereIn('m.movement_type', self::RETURN_TYPES)
            ->get()
            ->map(fn ($row) => $this->presentRow($row));
    }

    /** Lines of the historical registry (expenses paid before the system), shaped like ledger rows. */
    public function historical(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return app(HistoricalExpenseImportService::class)
            ->reportRows(Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay())
            ->map(fn ($line) => (object) [
                'id' => (int) $line->id,
                'entry_number' => $line->import_reference,
                'occurred_at' => Carbon::parse($line->spent_on)->startOfDay(),
                'movement_type' => 'historical_expense',
                'category' => $line->category,
                'reference' => $line->import_reference,
                'description' => trim($line->designation.($line->details ? ' — '.$line->details : '')),
                'beneficiary' => null,
                'location' => null,
                'custody' => HistoricalExpenseImportService::SOURCE_LABEL,
                'recorded_by' => null,
                'amount' => (int) $line->amount,
                'historical' => true,
            ]);
    }

    /** Expenses per calendar month of the period (months without expense included). */
    public function byMonth(Collection $rows, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $grouped = $rows->groupBy(fn ($row) => $row->occurred_at->format('Y-m'));
        $months = collect();
        $cursor = Carbon::parse($from)->startOfMonth();
        $end = Carbon::parse($to)->startOfMonth();
        while ($cursor->lte($end) && $months->count() < 120) {
            $key = $cursor->format('Y-m');
            $items = $grouped->get($key, collect());
            $months->push((object) [
                'key' => $key,
                'label' => self::MONTHS_SHORT[(int) $cursor->month].($from->year !== $to->year ? ' '.$cursor->format('y') : ''),
                'long_label' => self::MONTHS[(int) $cursor->month].' '.$cursor->year,
                'count' => $items->count(),
                'amount' => (int) $items->sum('amount'),
            ]);
            $cursor->addMonth();
        }

        return $months;
    }

    public static function categoryFor(string $movementType, ?string $sourceType, ?string $expenseCategory): string
    {
        if ($movementType === 'expense_payment') {
            return match ($sourceType) {
                'employee_daily_bonus_payout' => 'Primes de performance',
                'courier_bonus_payout' => 'Primes des livreurs',
                'year_end_reward' => 'Récompenses de fin d’année',
                default => $expenseCategory ?: 'Dépenses diverses',
            };
        }

        return match ($movementType) {
            'salary_payment' => 'Salaires',
            'salary_advance', 'staff_advance_paid' => 'Avances au personnel',
            'staff_loan_disbursed' => 'Prêts au personnel',
            'supplier_payment' => 'Fournisseurs',
            'external_loan_repayment' => 'Remboursements d’emprunts',
            'tontine_contribution' => 'Tontines',
            'equipment_purchase_advance' => 'Achats de matériel',
            'commission_paid' => 'Commissions',
            'cash_refund' => 'Remboursements clients',
            'cash_shortage_approved', 'transit_shortage_approved' => 'Manques de caisse validés',
            'salary_advance_reversal' => 'Retour d’avance sur salaire',
            'equipment_purchase_cash_return' => 'Retour d’achat de matériel',
            'staff_advance_repaid' => 'Remboursement d’avance',
            'year_end_reward_envelope_return' => 'Retour d’enveloppe de fin d’année',
            default => \App\Support\FinanceDisplayLabels::movement($movementType),
        };
    }

    private function baseQuery(CarbonInterface $from, CarbonInterface $to, ?int $locationId)
    {
        return DB::table('finance_cash_movements as m')
            ->leftJoin('finance_expense_payments as p', function ($join): void {
                $join->on('p.id', '=', 'm.source_id')->where('m.source_type', '=', 'expense_payment');
            })
            ->leftJoin('finance_expense_requests as r', 'r.id', '=', 'p.expense_request_id')
            ->leftJoin('stock_locations as l', 'l.id', '=', 'm.stock_location_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.created_by')
            ->whereBetween('m.occurred_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->when($locationId, fn ($query) => $query->where('m.stock_location_id', $locationId))
            ->orderBy('m.occurred_at')
            ->orderBy('m.id')
            ->select([
                'm.id', 'm.entry_number', 'm.movement_type', 'm.source_type', 'm.source_reference', 'm.amount',
                'm.occurred_at', 'm.description', 'm.from_custody',
                'r.category_name', 'r.beneficiary', 'r.reference as expense_reference', 'r.description as expense_description',
                'l.name as location_name', 'u.name as recorded_by',
            ]);
    }

    private function presentRow(object $row): object
    {
        return (object) [
            'id' => (int) $row->id,
            'entry_number' => $row->entry_number,
            'occurred_at' => Carbon::parse($row->occurred_at),
            'movement_type' => $row->movement_type,
            'category' => self::categoryFor((string) $row->movement_type, $row->source_type, $row->category_name),
            'reference' => $row->expense_reference ?: ($row->source_reference ?: $row->entry_number),
            'description' => $row->expense_description ?: (string) $row->description,
            'beneficiary' => $row->beneficiary,
            'location' => $row->location_name,
            'custody' => \App\Support\FinanceDisplayLabels::custody($row->from_custody),
            'recorded_by' => $row->recorded_by,
            'amount' => (int) $row->amount,
            'historical' => false,
        ];
    }
}
