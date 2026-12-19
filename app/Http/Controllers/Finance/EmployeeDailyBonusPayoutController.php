<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceAuditEvent;
use App\Models\FinanceGeneralCashSetting;
use App\Models\User;
use App\Notifications\FinanceWorkflowNotification;
use App\Services\DailyShopPerformanceBonusService;
use App\Services\FinanceCashLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeDailyBonusPayoutController extends Controller
{
    public function store(Request $request, DailyShopPerformanceBonusService $bonuses): RedirectResponse
    {
        $employee = $request->user();
        abort_unless(in_array($employee->user_type, [User::ROLE_MANAGER, User::ROLE_SECRETARY, User::ROLE_CALL_CENTER], true), 403);
        $data = $request->validate([
            'payout_method' => ['required', 'in:cash,salary'],
            'bonus_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $currentDay = now()->toDateString();
        $today = $data['bonus_date'] ?? $currentDay;
        $isPastDay = $today !== $currentDay;
        if ($today > $currentDay || $today < now()->subDays(60)->toDateString()) {
            throw ValidationException::withMessages(['daily_bonus' => 'Cette date ne permet pas de réclamer une prime.']);
        }
        if ($isPastDay && $data['payout_method'] === 'salary' && $today < now()->startOfMonth()->toDateString()) {
            throw ValidationException::withMessages(['daily_bonus' => 'Le salaire du mois concerné est clôturé : cette prime ne peut être réclamée qu’à la caisse générale.']);
        }
        $amount = $isPastDay
            ? $bonuses->employeeRecordedBonusForDay($employee, $today)
            : (int) $bonuses->employeeSnapshot($employee, now())['bonus'];
        if ($amount <= 0) {
            throw ValidationException::withMessages(['daily_bonus' => $isPastDay
                ? 'Aucune prime n’est enregistrée pour ce jour.'
                : 'Aucune prime n’est disponible pour aujourd’hui. La boutique doit d’abord atteindre son objectif.']);
        }

        $cashier = null;
        if ($data['payout_method'] === 'cash') {
            $cashierId = FinanceGeneralCashSetting::query()->whereKey(1)->value('cashier_user_id');
            $cashier = $cashierId ? User::query()->whereKey($cashierId)->where('active', true)->first() : null;
            if (! $cashier) {
                throw ValidationException::withMessages(['daily_bonus' => 'Aucun caissier général actif n’est désigné. Tu peux choisir l’ajout au salaire ou réessayer plus tard.']);
            }
        }

        DB::transaction(function () use ($employee, $today, $amount, $data, $cashier): void {
            $existing = DB::table('employee_daily_bonus_requests')
                ->where('employee_id', $employee->id)->where('bonus_date', $today)->lockForUpdate()->first();
            if ($existing && ! in_array($existing->status, ['rejected', 'cancelled'], true)) {
                throw ValidationException::withMessages(['daily_bonus' => 'Un choix a déjà été enregistré pour la prime de ce jour.']);
            }

            $now = now();
            $status = $data['payout_method'] === 'salary' ? 'added_to_salary' : 'requested';
            $values = [
                'amount' => $amount,
                'payout_method' => $data['payout_method'],
                'status' => $status,
                'requested_at' => $now,
                'handled_by' => null,
                'handled_at' => $status === 'added_to_salary' ? $now : null,
                'cashier_note' => null,
                'updated_at' => $now,
            ];
            if ($existing) {
                DB::table('employee_daily_bonus_requests')->where('id', $existing->id)->update($values);
                $requestId = (int) $existing->id;
            } else {
                $requestId = (int) DB::table('employee_daily_bonus_requests')->insertGetId($values + [
                    'employee_id' => $employee->id, 'bonus_date' => $today, 'created_at' => $now,
                ]);
            }

            FinanceAuditEvent::query()->create([
                'subject_type' => 'EmployeeDailyBonusRequest', 'subject_id' => $requestId,
                'action' => $status === 'added_to_salary' ? 'daily_performance_bonus_added_to_salary' : 'daily_performance_bonus_payout_requested',
                'after_values' => ['employee_id' => $employee->id, 'bonus_date' => $today, 'amount' => $amount, 'method' => $data['payout_method'], 'status' => $status],
                'reason' => $status === 'added_to_salary' ? 'L’employé a choisi d’ajouter sa prime journalière au salaire du mois.' : 'L’employé demande la remise en espèces de sa prime journalière.',
                'user_id' => $employee->id, 'created_at' => $now,
            ]);

            if ($cashier) {
                $cashier->notify(new FinanceWorkflowNotification(
                    'Prime journalière à remettre',
                    $employee->name.' réclame '.number_format($amount, 0, ',', ' ').' F CFA de prime de performance du '.\Carbon\Carbon::parse($today)->format('d/m/Y').'.',
                    route('employee-daily-bonuses.payouts.index'),
                    'payments',
                    ['bonus_request_id' => $requestId],
                ));
            }
        });

        return back()->with('success', $data['payout_method'] === 'salary'
            ? ($isPastDay ? 'La prime du '.\Carbon\Carbon::parse($today)->format('d/m/Y').' a été ajoutée au salaire de ce mois.' : 'La prime du jour a été ajoutée au salaire de ce mois.')
            : 'Ta demande a été envoyée au caissier général.');
    }

    public function index(Request $request): View
    {
        $this->authorizeCashier($request->user());
        $requests = DB::table('employee_daily_bonus_requests as r')
            ->join('users as u', 'u.id', '=', 'r.employee_id')
            ->leftJoin('users as h', 'h.id', '=', 'r.handled_by')
            ->where('r.payout_method', 'cash')
            ->where('r.status', '<>', 'cancelled')
            ->orderByRaw("CASE WHEN r.status = 'requested' THEN 0 WHEN r.status = 'rejected' THEN 2 ELSE 1 END")
            ->orderByDesc('r.requested_at')
            ->paginate(20, ['r.*', 'u.name as employee_name', 'u.phone as employee_phone', 'h.name as handler_name']);

        return view('finance.employee-daily-bonus-payouts', compact('requests'));
    }

    public function cancel(Request $request, int $bonusRequest): RedirectResponse
    {
        $employee = $request->user();
        abort_unless(in_array($employee->user_type, [User::ROLE_MANAGER, User::ROLE_SECRETARY, User::ROLE_CALL_CENTER], true), 403);

        $cancelledRequest = DB::transaction(function () use ($employee, $bonusRequest): ?array {
            $item = DB::table('employee_daily_bonus_requests')->where('id', $bonusRequest)->lockForUpdate()->first();
            abort_unless($item && (int) $item->employee_id === (int) $employee->id, 404);
            if ($item->status === 'cancelled') {
                return null;
            }
            if ($item->payout_method !== 'cash' || $item->status !== 'requested') {
                throw ValidationException::withMessages(['daily_bonus' => 'Cette demande ne peut plus être annulée : le caissier l’a déjà traitée ou le choix concerne le salaire.']);
            }

            DB::table('employee_daily_bonus_requests')->where('id', $item->id)->update([
                'status' => 'cancelled', 'handled_by' => $employee->id, 'handled_at' => now(), 'updated_at' => now(),
                'cashier_note' => 'Annulée par l’employé avant traitement par le caissier général.',
            ]);

            FinanceAuditEvent::query()->create([
                'subject_type' => 'EmployeeDailyBonusRequest', 'subject_id' => $item->id,
                'action' => 'daily_performance_bonus_payout_cancelled',
                'before_values' => ['status' => $item->status, 'amount' => (int) $item->amount],
                'after_values' => ['status' => 'cancelled', 'employee_id' => (int) $employee->id, 'amount' => (int) $item->amount],
                'reason' => 'L’employé a annulé sa demande avant sa validation par le caissier général.',
                'user_id' => $employee->id, 'created_at' => now(),
            ]);

            return [
                'id' => (int) $item->id,
                'employee_name' => $employee->name,
                'amount' => (int) $item->amount,
                'bonus_date' => (string) $item->bonus_date,
            ];
        });

        if ($cancelledRequest) {
            try {
                $legacyMessage = $cancelledRequest['employee_name'].' réclame '.number_format($cancelledRequest['amount'], 0, ',', ' ').' F CFA de prime de performance du '.\Carbon\Carbon::parse($cancelledRequest['bonus_date'])->format('d/m/Y').'.';
                DB::table('notifications')->where('type', FinanceWorkflowNotification::class)
                    ->get(['id', 'data'])->each(function ($notification) use ($bonusRequest, $legacyMessage): void {
                        $payload = json_decode((string) $notification->data, true);
                        $isCurrentRequest = (int) ($payload['bonus_request_id'] ?? 0) === $bonusRequest;
                        $isLegacyRequest = ($payload['title'] ?? null) === 'Prime journalière à remettre'
                            && ($payload['message'] ?? null) === $legacyMessage;
                        if ($isCurrentRequest || $isLegacyRequest) {
                            DB::table('notifications')->where('id', $notification->id)->delete();
                        }
                    });
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return back()->with('success', 'Ta demande a été annulée. Elle a été retirée de la file du caissier général.');
    }

    public function handle(Request $request, int $bonusRequest, FinanceCashLedgerService $ledger): RedirectResponse
    {
        $cashier = $request->user();
        $this->authorizeCashier($cashier);
        $data = $request->validate([
            'decision' => ['required', 'in:paid,rejected'],
            'cashier_note' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected'],
        ]);

        DB::transaction(function () use ($request, $bonusRequest, $data, $ledger): void {
            $item = DB::table('employee_daily_bonus_requests')->where('id', $bonusRequest)->lockForUpdate()->first();
            abort_unless($item && $item->payout_method === 'cash', 404);
            if ($item->status !== 'requested') {
                throw ValidationException::withMessages(['daily_bonus' => 'Cette demande a déjà été traitée.']);
            }

            if ($data['decision'] === 'paid') {
                $movement = $ledger->record([
                    'movement_type' => 'expense_payment', 'from_custody' => \App\Services\FinanceCashLedgerService::DISBURSEMENT, 'to_custody' => 'external',
                    'amount' => (int) $item->amount, 'stock_location_id' => null,
                    'source_type' => 'employee_daily_bonus_payout', 'source_id' => $item->id,
                    'source_key' => 'employee-daily-bonus:'.$item->id,
                    'source_reference' => 'Prime performance · '.\Carbon\Carbon::parse($item->bonus_date)->format('d/m/Y'),
                    'occurred_at' => now(),
                    'description' => 'Prime de performance remise à '.$this->employeeName((int) $item->employee_id).' depuis la sous-caisse générale.',
                    'created_by' => $request->user()->id, 'compartment_key' => 'exploitation',
                ]);
                $movementId = $movement?->id;
            } else {
                $movementId = null;
            }

            $status = $data['decision'] === 'paid' ? 'paid' : 'rejected';
            DB::table('employee_daily_bonus_requests')->where('id', $item->id)->update([
                'status' => $status, 'handled_by' => $request->user()->id, 'handled_at' => now(),
                'cashier_note' => $data['cashier_note'] ?? null, 'finance_cash_movement_id' => $movementId, 'updated_at' => now(),
            ]);
            FinanceAuditEvent::query()->create([
                'subject_type' => 'EmployeeDailyBonusRequest', 'subject_id' => $item->id,
                'action' => $status === 'paid' ? 'daily_performance_bonus_paid' : 'daily_performance_bonus_rejected',
                'before_values' => ['status' => $item->status, 'amount' => (int) $item->amount],
                'after_values' => ['status' => $status, 'employee_id' => (int) $item->employee_id, 'amount' => (int) $item->amount, 'cash_movement_id' => $movementId],
                'reason' => $data['cashier_note'] ?? 'Prime journalière remise en espèces par le caissier général.',
                'user_id' => $request->user()->id, 'created_at' => now(),
            ]);

            $employee = User::query()->find($item->employee_id);
            if ($employee) {
                $employee->notify(new FinanceWorkflowNotification(
                    $status === 'paid' ? 'Prime journalière payée' : 'Demande de prime à corriger',
                    $status === 'paid'
                        ? 'Le caissier général t’a remis '.number_format((int) $item->amount, 0, ',', ' ').' F CFA de prime journalière.'
                        : 'Le caissier général n’a pas validé ta demande. Motif : '.($data['cashier_note'] ?? 'à corriger.'),
                    route('employees.self-service'), 'payments',
                ));
            }
        });

        return redirect()->route('employee-daily-bonuses.payouts.index')->with('success', $data['decision'] === 'paid'
            ? 'Paiement enregistré depuis la sous-caisse générale.' : 'La demande a été refusée avec son motif.');
    }

    private function authorizeCashier(User $user): void
    {
        $cashierId = FinanceGeneralCashSetting::query()->whereKey(1)->value('cashier_user_id');
        abort_unless($user->active && $cashierId && (int) $cashierId === (int) $user->id, 403,
            'Cette page est réservée au caissier général désigné.');
    }

    private function employeeName(int $employeeId): string
    {
        return User::query()->whereKey($employeeId)->value('name') ?: 'employé #'.$employeeId;
    }
}
