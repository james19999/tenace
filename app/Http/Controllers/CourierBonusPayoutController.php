<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\FinanceGeneralCashSetting;
use App\Models\StockLocation;
use App\Notifications\FinanceWorkflowNotification;
use App\Services\FinanceCashLedgerService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourierBonusPayoutController extends Controller
{
    public function request(Request $request, int $week): RedirectResponse
    {
        $courier = $request->user();
        abort_unless($courier->user_type === User::ROLE_LIVREUR, 403);
        $cashierId = FinanceGeneralCashSetting::query()->whereKey(1)->value('cashier_user_id');
        $cashier = $cashierId ? User::query()->whereKey($cashierId)->where('active', true)->first() : null;
        if (! $cashier) {
            throw ValidationException::withMessages(['bonus' => 'Aucun caissier général actif n’est désigné. La demande de retrait est momentanément indisponible.']);
        }
        $location = $courier->primaryStockLocation;
        if (! $location || $location->type !== 'shop' || ! $location->is_active) {
            throw ValidationException::withMessages(['bonus' => 'Ta boutique de rattachement n’est pas configurée. Contacte le responsable avant de demander le retrait.']);
        }

        DB::transaction(function () use ($courier, $week, $location, $cashier): void {
            $period = DB::table('courier_bonus_weeks')->where('id', $week)->lockForUpdate()->first();
            abort_unless($period, 404);
            if ($period->status !== 'approved' || Carbon::parse($period->week_end)->endOfDay()->isFuture()) {
                throw ValidationException::withMessages(['bonus' => 'La demande sera disponible après la fin de la semaine et la validation des primes par le manager.']);
            }

            $award = DB::table('courier_bonus_awards')->where('week_id', $period->id)->where('courier_id', $courier->id)->first();
            if (! $award || (int) $award->total_amount <= 0) {
                throw ValidationException::withMessages(['bonus' => 'Aucune prime n’est à retirer pour cette semaine.']);
            }

            $existing = DB::table('courier_bonus_payout_requests')->where('week_id', $period->id)->where('courier_id', $courier->id)->lockForUpdate()->first();
            if ($existing && $existing->status !== 'rejected') {
                throw ValidationException::withMessages(['bonus' => 'Une demande existe déjà pour cette semaine.']);
            }

            $values = ['amount' => (int) $award->total_amount, 'stock_location_id' => $location->id, 'status' => 'requested', 'requested_at' => now(), 'handled_by' => null, 'handled_at' => null, 'manager_note' => null, 'updated_at' => now()];
            if ($existing) {
                DB::table('courier_bonus_payout_requests')->where('id', $existing->id)->update($values);
            } else {
                $values += ['week_id' => $period->id, 'courier_id' => $courier->id, 'created_at' => now()];
                DB::table('courier_bonus_payout_requests')->insert($values);
            }

            DB::table('courier_bonus_audits')->insert([
                'week_id' => $period->id, 'actor_id' => $courier->id, 'event' => 'payout_requested',
                'reason' => 'Demande de remise de prime envoyée par le livreur.',
                'after_data' => json_encode(['courier_id' => $courier->id, 'amount' => (int) $award->total_amount], JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $cashier->notify(new FinanceWorkflowNotification(
                'Retrait de prime à traiter',
                $courier->name.' demande le retrait de '.number_format((int) $award->total_amount, 0, ',', ' ').' F CFA à la sous-caisse générale.',
                route('courier-bonuses.payouts'),
                'payments',
            ));
        });

        return redirect()->route('employees.self-service')->with('success', 'Ta demande de retrait a été envoyée au caissier général pour autorisation.');
    }

    public function index(Request $request): View
    {
        $this->authorizeGeneralCashier($request->user());
        $requests = DB::table('courier_bonus_payout_requests as r')
            ->join('courier_bonus_weeks as w', 'w.id', '=', 'r.week_id')
            ->join('users as u', 'u.id', '=', 'r.courier_id')
            ->leftJoin('stock_locations as s', 's.id', '=', 'r.stock_location_id')
            ->leftJoin('users as h', 'h.id', '=', 'r.handled_by')
            ->select('r.*', 'w.week_start', 'w.week_end', 'u.name as courier_name', 'u.phone as courier_phone', 's.name as shop_name', 'h.name as handler_name')
            ->orderByRaw("CASE WHEN r.status = 'requested' THEN 0 WHEN r.status = 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('r.requested_at')
            ->paginate(20);

        return view('courier-bonuses.payouts', compact('requests'));
    }

    public function handle(Request $request, int $payout, FinanceCashLedgerService $ledger): RedirectResponse
    {
        $this->authorizeGeneralCashier($request->user());
        $data = $request->validate([
            'decision' => ['required', 'in:paid,rejected'],
            'manager_note' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ]);

        DB::transaction(function () use ($request, $payout, $data, $ledger): void {
            $item = DB::table('courier_bonus_payout_requests')->where('id', $payout)->lockForUpdate()->first();
            abort_unless($item, 404);

            if ($data['decision'] === 'paid' && ! in_array($item->status, ['requested', 'approved'], true)) {
                throw ValidationException::withMessages(['payout' => 'Seules les demandes en attente de paiement peuvent être réglées.']);
            }
            if ($data['decision'] === 'rejected' && ! in_array($item->status, ['requested', 'approved'], true)) {
                throw ValidationException::withMessages(['payout' => 'Cette demande a déjà été traitée.']);
            }

            $status = $data['decision'];
            if ($status === 'paid') {
                $ledger->record([
                    'movement_type' => 'expense_payment',
                    'from_custody' => \App\Services\FinanceCashLedgerService::DISBURSEMENT,
                    'to_custody' => 'external',
                    'amount' => (int) $item->amount,
                    'stock_location_id' => null,
                    'source_type' => 'courier_bonus_payout',
                    'source_id' => $item->id,
                    'source_key' => 'courier-bonus-payout:'.$item->id,
                    'source_reference' => 'Prime livreur · '.Carbon::parse(DB::table('courier_bonus_weeks')->where('id', $item->week_id)->value('week_start'))->format('d/m/Y'),
                    'occurred_at' => now(),
                    'description' => 'Prime hebdomadaire remise à '.$this->courierName((int) $item->courier_id).' depuis la sous-caisse générale.',
                    'created_by' => $request->user()->id,
                    'compartment_key' => 'exploitation',
                ]);
            }
            DB::table('courier_bonus_payout_requests')->where('id', $item->id)->update([
                'status' => $status, 'handled_by' => $request->user()->id, 'handled_at' => now(),
                'manager_note' => $data['manager_note'] ?? null, 'updated_at' => now(),
            ]);
            DB::table('courier_bonus_audits')->insert([
                'week_id' => $item->week_id, 'actor_id' => $request->user()->id,
                'event' => $status === 'paid' ? 'payout_handed_over' : 'payout_rejected',
                'reason' => $data['manager_note'] ?? ($status === 'paid' ? 'Prime remise en espèces au livreur par le caissier général.' : 'Demande refusée par le caissier général.'),
                'before_data' => json_encode(['status' => $item->status, 'amount' => (int) $item->amount], JSON_UNESCAPED_UNICODE),
                'after_data' => json_encode(['status' => $status, 'courier_id' => (int) $item->courier_id, 'amount' => (int) $item->amount], JSON_UNESCAPED_UNICODE),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $courier = User::query()->find($item->courier_id);
            if ($courier) {
                $courierMessage = match ($status) {
                    'paid' => 'Le caissier général a payé ta prime de '.number_format((int) $item->amount, 0, ',', ' ').' F CFA. Les deux bons sont disponibles dans Mon espace personnel.',
                    default => 'Ta demande de retrait a été refusée. Motif : '.($data['manager_note'] ?? 'à corriger.'),
                };
                $courier->notify(new FinanceWorkflowNotification(
                    $status === 'paid' ? 'Prime payée à la sous-caisse générale' : 'Demande de prime à corriger',
                    $courierMessage,
                    route('employees.self-service'),
                    'payments',
                ));
            }
        });

        $message = match ($data['decision']) {
            'paid' => 'Paiement enregistré. Les deux bons peuvent être imprimés.',
            default => 'Demande refusée. Le livreur pourra la renvoyer après correction.',
        };
        return redirect()->route('courier-bonuses.payouts')->with('success', $message);
    }

    public function receipt(Request $request, int $payout): View
    {
        $item = DB::table('courier_bonus_payout_requests as r')
            ->join('courier_bonus_weeks as w', 'w.id', '=', 'r.week_id')
            ->join('users as u', 'u.id', '=', 'r.courier_id')
            ->leftJoin('users as h', 'h.id', '=', 'r.handled_by')
            ->where('r.id', $payout)
            ->select('r.*', 'w.week_start', 'w.week_end', 'u.name as courier_name', 'u.phone as courier_phone', 'h.name as cashier_name')
            ->first();
        abort_unless($item && $item->status === 'paid', 404);

        $viewer = $request->user();
        $isCourier = $viewer->user_type === User::ROLE_LIVREUR && (int) $viewer->id === (int) $item->courier_id;
        $cashierId = FinanceGeneralCashSetting::query()->whereKey(1)->value('cashier_user_id');
        $isAssignedCashier = $viewer->active && $cashierId && (int) $cashierId === (int) $viewer->id;
        abort_unless($isCourier || $isAssignedCashier, 403, 'Ce reçu est réservé au livreur concerné et au caissier général.');

        $item->receipt_number = sprintf('PRM-%s-%06d', Carbon::parse($item->week_start)->format('Y'), $item->id);
        return view('courier-bonuses.receipt', compact('item'));
    }

    private function authorizeGeneralCashier(User $user): void
    {
        $cashierId = FinanceGeneralCashSetting::query()->whereKey(1)->value('cashier_user_id');
        abort_unless($user->active && $cashierId && (int) $cashierId === (int) $user->id, 403,
            'Cette page est réservée au caissier général désigné.');
    }

    private function courierName(int $courierId): string
    {
        return User::query()->whereKey($courierId)->value('name') ?: 'livreur #'.$courierId;
    }
}
