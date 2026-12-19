<?php

namespace App\Services;

use App\Models\FinanceCashMovement;
use App\Models\FinanceCashClosure;
use App\Models\FinanceCashRemittance;
use App\Models\StockLocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinanceCashLedgerService
{
    /** Main safe of the head office, funded by the shops and managed by the DG. */
    public const GENERAL = 'general_cash';

    /** Sub general cash: funded by the DG from the general cash; every payment leaves from it. */
    public const DISBURSEMENT = 'disbursement_cash';

    /** Both head-office tills: moving money between them is neither a receipt nor an expense. */
    public const HEAD_OFFICE = [self::GENERAL, self::DISBURSEMENT];

    /** Tills with a daily count. */
    public const COUNTED = [self::GENERAL, self::DISBURSEMENT];

    private const CUSTODIES = ['external', 'shop', 'transit', self::GENERAL, self::DISBURSEMENT];

    public function record(array $attributes): FinanceCashMovement
    {
        return DB::transaction(function () use ($attributes): FinanceCashMovement {
            $compartmentKey = $attributes['compartment_key'] ?? null;
            unset($attributes['compartment_key']);
            $sourceKey = $attributes['source_key'] ?? null;
            if ($sourceKey) {
                $existing = FinanceCashMovement::query()->where('source_key', $sourceKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $from = $attributes['from_custody'];
            $to = $attributes['to_custody'];
            $amount = (int) $attributes['amount'];
            if (! in_array($from, self::CUSTODIES, true) || ! in_array($to, self::CUSTODIES, true) || $from === $to || $amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Le mouvement de caisse est invalide.']);
            }

            foreach (array_values(array_intersect(self::COUNTED, array_unique([$from, $to]))) as $countedCustody) {
                $movementAt = \Illuminate\Support\Carbon::parse($attributes['occurred_at']);
                $movementDate = $movementAt->toDateString();
                $awaitingReview = FinanceCashClosure::query()->forCustody($countedCustody)->whereDate('closing_date', $movementDate)
                    ->where('status', 'awaiting_review')->exists();
                $closedClosure = FinanceCashClosure::query()->forCustody($countedCustody)->whereDate('closing_date', $movementDate)
                    ->where('status', 'closed')->orderByDesc('reviewed_at')->first();
                $isApprovedClosureAdjustment = ($attributes['source_type'] ?? null) === 'finance_cash_closure'
                    && ! empty($attributes['source_id'])
                    && FinanceCashClosure::query()
                        ->whereKey($attributes['source_id'])
                        ->where('status', 'closed')
                        ->where('reviewed_by', $attributes['created_by'] ?? auth()->id())
                        ->exists();
                $beforeValidatedCount = $closedClosure
                    && ($closedClosure->reviewed_at === null || ! $movementAt->greaterThan($closedClosure->reviewed_at));
                if (($awaitingReview || $beforeValidatedCount) && ! $isApprovedClosureAdjustment) {
                    throw ValidationException::withMessages(['amount' => $awaitingReview
                        ? 'Le comptage du jour de la '.self::label($countedCustody).' attend le contrôle du DG : les mouvements reprendront après sa validation.'
                        : 'Ce mouvement est antérieur au dernier comptage validé de la '.self::label($countedCustody).'. La caisse reste ouverte pour les nouvelles opérations après validation.']);
                }
            }

            $lockKeys = array_values(array_unique(array_filter([
                $this->lockKey($from, $attributes),
                $this->lockKey($to, $attributes),
            ])));
            sort($lockKeys);
            foreach ($lockKeys as $key) {
                DB::table('finance_cash_locks')->insertOrIgnore([
                    'lock_key' => $key,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            DB::table('finance_cash_locks')->whereIn('lock_key', $lockKeys)->orderBy('lock_key')->lockForUpdate()->get();

            if ($from !== 'external') {
                $balance = $this->balance($from, $attributes['stock_location_id'] ?? null, $attributes['remittance_id'] ?? null);
                if ($balance < $amount) {
                    throw ValidationException::withMessages([
                        'amount' => $from === self::DISBURSEMENT
                            ? 'Le solde de la sous-caisse générale est insuffisant : '.number_format($balance, 0, ',', ' ').' F disponibles pour '.number_format($amount, 0, ',', ' ').' F à payer. Demande un approvisionnement au DG (Comptabilité → Sous-caisse générale).'
                            : 'Le solde disponible dans cette caisse est insuffisant. Solde actuel : '.number_format($balance, 0, ',', ' ').' F.',
                    ]);
                }
            }

            $movement = FinanceCashMovement::query()->create(array_merge($attributes, [
                'entry_number' => 'TMP-'.Str::uuid(),
                'created_by' => $attributes['created_by'] ?? auth()->id(),
            ]));
            $movement->update(['entry_number' => sprintf('FIN-%s-%08d', now()->format('Y'), $movement->id)]);

            app(FinanceCashCompartmentsService::class)->recordMovement($movement->fresh(), $compartmentKey);

            return $movement->fresh();
        });
    }

    public static function label(string $custody): string
    {
        return match ($custody) {
            self::DISBURSEMENT => 'sous-caisse générale',
            self::GENERAL => 'caisse générale',
            default => \App\Support\FinanceDisplayLabels::custody($custody),
        };
    }

    /** Money held at the head office: general cash + sub general cash. */
    public function headOfficeBalance(): int
    {
        return $this->balance(self::GENERAL) + $this->balance(self::DISBURSEMENT);
    }

    public function balance(string $custody, ?int $locationId = null, ?int $remittanceId = null): int
    {
        $query = FinanceCashMovement::query();
        if ($custody === 'shop') {
            $query->where('stock_location_id', $locationId);
        } elseif ($custody === 'transit') {
            $query->where('remittance_id', $remittanceId);
        }

        return (int) $query->selectRaw(
            'COALESCE(SUM(CASE WHEN to_custody = ? THEN amount ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN from_custody = ? THEN amount ELSE 0 END), 0) as balance',
            [$custody, $custody]
        )->value('balance');
    }

    public function initializeGeneralCash(int $amount, string $occurredAt, User $director, string $reason): FinanceCashMovement
    {
        abort_unless($director->isAdmin(), 403);
        if ($amount < 0) {
            throw ValidationException::withMessages(['amount' => 'Le fonds initial ne peut pas être négatif.']);
        }

        return DB::transaction(function () use ($amount, $occurredAt, $director, $reason): FinanceCashMovement {
            if (DB::table('finance_general_openings')->exists()) {
                throw ValidationException::withMessages(['amount' => 'Le fonds initial de la caisse générale a déjà été enregistré. Toute correction doit passer par un mouvement tracé.']);
            }
            DB::table('finance_general_openings')->insert([
                'opening_key' => 'general_cash', 'amount' => $amount, 'occurred_at' => $occurredAt, 'reason' => $reason,
                'created_by' => $director->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($amount === 0) {
                return new FinanceCashMovement(['amount' => 0, 'description' => $reason, 'created_by' => $director->id]);
            }

            return $this->record([
                'movement_type' => 'opening_balance',
                'from_custody' => 'external',
                'to_custody' => 'general_cash',
                'amount' => $amount,
                'source_type' => 'opening_balance',
                'source_key' => 'opening:general_cash',
                'source_reference' => 'Fonds initial caisse générale',
                'occurred_at' => $occurredAt,
                'description' => $reason,
                'created_by' => $director->id,
            ]);
        });
    }

    public function initializeShopCash(int $locationId, int $amount, string $occurredAt, User $actor, string $reason): void
    {
        abort_unless($actor->isAdmin() || $actor->isManager(), 403);
        if ($amount < 0) {
            throw ValidationException::withMessages(['amount' => 'Le fonds initial ne peut pas être négatif.']);
        }

        DB::transaction(function () use ($locationId, $amount, $occurredAt, $actor, $reason): void {
            $location = StockLocation::query()->whereKey($locationId)->where('type', 'shop')->where('is_active', true)->firstOrFail();
            if (! $actor->isAdmin() && (int) $location->responsible_user_id !== (int) $actor->id) {
                abort(403);
            }
            $exists = DB::table('finance_shop_openings')->where('stock_location_id', $location->id)->exists();
            if ($exists) {
                throw ValidationException::withMessages(['stock_location_id' => 'Le fonds initial de cette boutique est déjà enregistré. Toute correction doit être validée et historisée.']);
            }
            DB::table('finance_shop_openings')->insert([
                'stock_location_id' => $location->id, 'amount' => $amount, 'occurred_at' => $occurredAt,
                'reason' => $reason, 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($amount > 0) {
                $this->record([
                    'movement_type' => 'opening_balance', 'from_custody' => 'external', 'to_custody' => 'shop',
                    'amount' => $amount, 'stock_location_id' => $location->id,
                    'source_type' => 'opening_balance', 'source_key' => 'opening:shop:'.$location->id,
                    'source_reference' => 'Fonds initial boutique '.$location->name, 'occurred_at' => $occurredAt,
                    'description' => $reason, 'created_by' => $actor->id,
                ]);
            }
        });
    }

    public function deliveredSalesForShopPeriod(int $locationId, string $from, string $to): int
    {
        return $this->deliveredSalesSummary($locationId, $from, $to)['remaining_to_remit'];
    }

    /** Calculate delivered sales and confirmed remittances for the selected location and dates. */
    public function deliveredSalesSummary(int $locationId, string $from, string $to): array
    {
        $location = StockLocation::query()->whereKey($locationId)->where('type', 'shop')->firstOrFail();
        $periodStart = \Illuminate\Support\Carbon::parse($from)->startOfDay();
        $periodEnd = \Illuminate\Support\Carbon::parse($to)->endOfDay();
        $rules = app(StockModuleSettingsService::class)->rules();
        $isWholesale = (int) ($rules['wholesale_sales_location_id'] ?? 0) === $locationId;
        $amountColumn = $isWholesale ? 'o.subtotal' : 'o.total';
        $responsibleUser = $location->responsible_user_id
            ? User::query()->find($location->responsible_user_id)
            : null;

        $sales = DB::table('orders as o')
            ->where('o.status', 'delivered')
            ->where('o.is_wholesale', $isWholesale)
            ->whereNotNull('o.delivered_at')
            ->where(function ($scope) use ($location, $locationId, $responsibleUser): void {
                if ($location->responsible_user_id) {
                    $scope->where('o.created_user', $location->responsible_user_id)
                        ->orWhere('o.order_by', $location->responsible_user_id);
                }
                if ($responsibleUser?->user_type === User::ROLE_MANAGER) {
                    $employees = User::query()->where(function ($query) use ($locationId, $responsibleUser): void {
                        $query->where('primary_stock_location_id', $locationId)
                            ->orWhere('id', $responsibleUser->id);
                    });
                    $creatorIds = (clone $employees)->select('id');
                    $courierIds = (clone $employees)->selectRaw('CAST(id AS CHAR)');
                    $scope->orWhereIn('o.created_user', $creatorIds)
                        ->orWhereIn('o.order_by', $creatorIds)
                        ->orWhereIn('o.user_id', $courierIds);
                }
                $scope->orWhereExists(function ($movements) use ($locationId): void {
                    $movements->selectRaw('1')->from('stock_movements as sm')
                        ->join('stock_movement_lines as sml', 'sml.movement_id', '=', 'sm.id')
                        ->whereColumn('sm.order_id', 'o.id')->where('sm.type', 'sale')
                        ->where('sm.status', 'posted')->where('sml.location_id', $locationId);
                })->orWhereExists(function ($payments) use ($locationId): void {
                    $payments->selectRaw('1')->from('finance_cash_movements as fcm')
                        ->join('order_payments as op', 'op.id', '=', 'fcm.source_id')
                        ->whereColumn('op.order_id', 'o.id')->where('fcm.stock_location_id', $locationId)
                        ->where('fcm.movement_type', 'sale_cash_received')
                        ->where('fcm.source_type', 'order_payment');
                });
            });

        $periodSales = (int) round((float) (clone $sales)
            ->whereBetween('o.delivered_at', [$periodStart, $periodEnd])->sum(DB::raw($amountColumn)));
        $confirmedRemittances = (int) FinanceCashRemittance::query()
            ->where('stock_location_id', $locationId)
            ->where('status', 'received')
            ->whereNotNull('received_at')
            ->whereDate('period_start', '>=', $periodStart->toDateString())
            ->whereDate('period_end', '<=', $periodEnd->toDateString())
            ->sum('handed_over_amount');

        return [
            'period_sales' => $periodSales,
            'confirmed_remittances' => $confirmedRemittances,
            'remaining_to_remit' => max(0, $periodSales - $confirmedRemittances),
        ];
    }

    /**
     * Explain the physical shop-cash balance at period end. The dashboard's
     * weekly turnover is gross delivered sales across all locations; this is
     * the cash remaining in one shop after its recorded ins and outs.
     */
    public function shopCashSummary(int $locationId, string $from, string $to): array
    {
        $base = FinanceCashMovement::query()->where('stock_location_id', $locationId);
        $openingBalance = (int) (clone $base)
            ->where('occurred_at', '<', $from.' 00:00:00')
            ->selectRaw("COALESCE(SUM(CASE WHEN to_custody = 'shop' THEN amount ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN from_custody = 'shop' THEN amount ELSE 0 END), 0) as balance")
            ->value('balance');
        $periodMovements = (clone $base)->where('occurred_at', '>=', $from.' 00:00:00')
            ->where('occurred_at', '<=', $to.' 23:59:59');
        $inflows = (int) (clone $periodMovements)->where('to_custody', 'shop')->sum('amount');
        $outflows = (int) (clone $periodMovements)->where('from_custody', 'shop')->sum('amount');
        $inflowDetails = (clone $periodMovements)->where('to_custody', 'shop')
            ->select('movement_type')->selectRaw('SUM(amount) as amount')->groupBy('movement_type')->get()
            ->map(fn ($row): array => ['movement_type' => $row->movement_type, 'amount' => (int) $row->amount])->values()->all();
        $outflowDetails = (clone $periodMovements)->where('from_custody', 'shop')
            ->select('movement_type')->selectRaw('SUM(amount) as amount')->groupBy('movement_type')->get()
            ->map(fn ($row): array => ['movement_type' => $row->movement_type, 'amount' => (int) $row->amount])->values()->all();
        $remittedAfterPeriod = $this->remittedAfterPeriod($locationId, $from, $to);

        return [
            'opening_balance' => $openingBalance,
            'period_inflows' => $inflows,
            'period_outflows' => $outflows,
            'remitted_after_period' => $remittedAfterPeriod,
            'closing_balance' => max(0, $openingBalance + $inflows - $outflows - $remittedAfterPeriod),
            'inflow_details' => $inflowDetails,
            'outflow_details' => $outflowDetails,
        ];
    }

    private function remittedAfterPeriod(int $locationId, string $from, string $to): int
    {
        return $this->remittedForPeriod($locationId, $from, $to, $to.' 23:59:59');
    }

    private function remittedForPeriod(int $locationId, string $from, string $to, ?string $after = null): int
    {
        return (int) FinanceCashMovement::query()
            ->join('finance_cash_remittances as remittances', 'remittances.id', '=', 'finance_cash_movements.remittance_id')
            ->where('remittances.stock_location_id', $locationId)
            ->whereDate('remittances.period_start', '<=', $to)
            ->whereDate('remittances.period_end', '>=', $from)
            ->where('finance_cash_movements.movement_type', 'remittance_handover')
            ->where('finance_cash_movements.from_custody', 'shop')
            ->where('finance_cash_movements.to_custody', 'transit')
            ->when($after, fn ($query) => $query->where('finance_cash_movements.occurred_at', '>', $after))
            ->sum('finance_cash_movements.amount');
    }

    private function lockKey(string $custody, array $attributes): ?string
    {
        return match ($custody) {
            'general_cash' => 'general_cash',
            'disbursement_cash' => 'disbursement_cash',
            'shop' => isset($attributes['stock_location_id']) ? 'shop:'.$attributes['stock_location_id'] : null,
            'transit' => isset($attributes['remittance_id']) ? 'transit:'.$attributes['remittance_id'] : null,
            default => null,
        };
    }
}
