<?php

namespace App\Services;

use App\Models\FinanceCashMovement;
use App\Models\FinanceGeneralCashSetting;
use App\Models\User;
use App\Notifications\FinanceWorkflowNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Sub general cash (« sous-caisse générale »).
 *
 * The DG moves money from the general cash to the sub general cash; the general
 * cashier pays everything from the sub general cash, never from the general cash.
 * The cashier may ask the DG for a top-up; the DG may take money back.
 */
class FinanceDisbursementCashService
{
    public function __construct(private readonly FinanceCashLedgerService $ledger)
    {
    }

    public function cashierId(): ?int
    {
        $id = FinanceGeneralCashSetting::query()->whereKey(1)->value('cashier_user_id');

        return $id ? (int) $id : null;
    }

    public function isCashier(?User $user): bool
    {
        return $user !== null && $this->cashierId() === (int) $user->id;
    }

    public function canView(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $user->isAccountant() || $this->isCashier($user));
    }

    public function canManage(?User $user): bool
    {
        return $user?->isAdmin() ?? false;
    }

    /** DG: general cash → sub general cash. */
    public function fund(User $director, int $amount, ?string $note, ?int $requestId = null): FinanceCashMovement
    {
        abort_unless($this->canManage($director), 403, 'Seul le DG peut approvisionner la sous-caisse générale.');
        $this->assertAmount($amount);

        return DB::transaction(function () use ($director, $amount, $note, $requestId): FinanceCashMovement {
            $available = $this->ledger->balance(FinanceCashLedgerService::GENERAL);
            if ($available < $amount) {
                throw ValidationException::withMessages(['amount' => 'La caisse générale ne contient que '.number_format($available, 0, ',', ' ').' F : impossible de transférer '.number_format($amount, 0, ',', ' ').' F.']);
            }

            $movement = $this->ledger->record([
                'movement_type' => 'disbursement_funding',
                'from_custody' => FinanceCashLedgerService::GENERAL,
                'to_custody' => FinanceCashLedgerService::DISBURSEMENT,
                'amount' => $amount,
                'stock_location_id' => null,
                'source_type' => $requestId ? 'finance_disbursement_request' : 'disbursement_funding',
                'source_id' => $requestId,
                'source_key' => $requestId ? 'disbursement-request:'.$requestId : 'disbursement-funding:'.Str::uuid(),
                'source_reference' => 'Approvisionnement de la sous-caisse générale',
                'occurred_at' => now(),
                'description' => 'Transfert de la caisse générale vers la sous-caisse générale par '.$director->name.($note ? ' : '.$note : '.'),
                'created_by' => $director->id,
            ]);
            $this->audit($director, 'disbursement_cash_funded', null, ['amount' => $amount, 'movement' => $movement->entry_number, 'request_id' => $requestId], $note);

            $cashier = $this->cashierId() ? User::query()->find($this->cashierId()) : null;
            if ($cashier && (int) $cashier->id !== (int) $director->id) {
                $cashier->notify(new FinanceWorkflowNotification(
                    'Sous-caisse approvisionnée',
                    'Le DG a transféré '.number_format($amount, 0, ',', ' ').' F dans la sous-caisse générale. Solde disponible : '.number_format($this->ledger->balance(FinanceCashLedgerService::DISBURSEMENT), 0, ',', ' ').' F.',
                    route('finance.disbursement.index'),
                    'savings',
                ));
            }

            return $movement;
        });
    }

    /** DG: sub general cash → general cash (money that was not spent). */
    public function takeBack(User $director, int $amount, string $reason): FinanceCashMovement
    {
        abort_unless($this->canManage($director), 403, 'Seul le DG peut reprendre l’argent de la sous-caisse.');
        $this->assertAmount($amount);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Indique le motif de la reprise.']);
        }

        return DB::transaction(function () use ($director, $amount, $reason): FinanceCashMovement {
            $movement = $this->ledger->record([
                'movement_type' => 'disbursement_return',
                'from_custody' => FinanceCashLedgerService::DISBURSEMENT,
                'to_custody' => FinanceCashLedgerService::GENERAL,
                'amount' => $amount,
                'stock_location_id' => null,
                'source_type' => 'disbursement_return',
                'source_key' => 'disbursement-return:'.Str::uuid(),
                'source_reference' => 'Reprise vers la caisse générale',
                'occurred_at' => now(),
                'description' => 'Reprise de la sous-caisse générale vers la caisse générale par '.$director->name.' : '.$reason,
                'created_by' => $director->id,
            ]);
            $this->audit($director, 'disbursement_cash_taken_back', null, ['amount' => $amount, 'movement' => $movement->entry_number], $reason);

            $cashier = $this->cashierId() ? User::query()->find($this->cashierId()) : null;
            if ($cashier && (int) $cashier->id !== (int) $director->id) {
                $cashier->notify(new FinanceWorkflowNotification(
                    'Reprise sur la sous-caisse',
                    'Le DG a repris '.number_format($amount, 0, ',', ' ').' F de la sous-caisse générale vers la caisse générale. Motif : '.$reason,
                    route('finance.disbursement.index'),
                    'undo',
                ));
            }

            return $movement;
        });
    }

    /** Cashier: ask the DG for a top-up. */
    public function requestFunding(User $cashier, int $amount, string $reason): object
    {
        abort_unless($this->isCashier($cashier) || $cashier->isAdmin(), 403, 'Seul le responsable de la caisse générale peut demander un approvisionnement.');
        $this->assertAmount($amount);

        return DB::transaction(function () use ($cashier, $amount, $reason): object {
            $now = now();
            $id = DB::table('finance_disbursement_requests')->insertGetId([
                'reference' => 'TMP-'.Str::random(24),
                'amount' => $amount,
                'reason' => Str::limit($reason, 1990),
                'status' => 'pending',
                'requested_by' => $cashier->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $reference = sprintf('APP-%s-%05d', $now->format('Y'), $id);
            DB::table('finance_disbursement_requests')->where('id', $id)->update(['reference' => $reference]);
            $this->audit($cashier, 'disbursement_funding_requested', null, ['reference' => $reference, 'amount' => $amount], $reason);

            User::query()->where('user_type', User::ROLE_ADMIN)->where('active', true)->get()->each->notify(new FinanceWorkflowNotification(
                'Demande d’approvisionnement de la sous-caisse',
                $cashier->name.' demande '.number_format($amount, 0, ',', ' ').' F pour la sous-caisse générale : '.Str::limit($reason, 140),
                route('finance.disbursement.index'),
                'request_quote',
            ));

            return DB::table('finance_disbursement_requests')->find($id);
        });
    }

    /** DG: accept (possibly a different amount) — the transfer is made at once. */
    public function approve(User $director, int $requestId, ?int $amount, ?string $note): object
    {
        abort_unless($this->canManage($director), 403);

        return DB::transaction(function () use ($director, $requestId, $amount, $note): object {
            $request = DB::table('finance_disbursement_requests')->lockForUpdate()->find($requestId);
            abort_unless($request, 404);
            if ($request->status !== 'pending') {
                throw ValidationException::withMessages(['request' => 'Cette demande a déjà été traitée.']);
            }
            $amount = $amount ?: (int) $request->amount;
            $movement = $this->fund($director, $amount, 'demande '.$request->reference.($note ? ' · '.$note : ''), (int) $request->id);
            DB::table('finance_disbursement_requests')->where('id', $request->id)->update([
                'status' => 'approved', 'decided_by' => $director->id, 'decided_at' => now(),
                'approved_amount' => $amount, 'decision_note' => $note, 'cash_movement_id' => $movement->id, 'updated_at' => now(),
            ]);
            $this->audit($director, 'disbursement_funding_approved', ['status' => 'pending', 'amount' => (int) $request->amount], ['status' => 'approved', 'amount' => $amount], $note);

            return DB::table('finance_disbursement_requests')->find($request->id);
        });
    }

    public function reject(User $director, int $requestId, string $note): void
    {
        abort_unless($this->canManage($director), 403);
        if (trim($note) === '') {
            throw ValidationException::withMessages(['decision_note' => 'Indique pourquoi la demande est refusée.']);
        }

        DB::transaction(function () use ($director, $requestId, $note): void {
            $request = DB::table('finance_disbursement_requests')->lockForUpdate()->find($requestId);
            abort_unless($request, 404);
            if ($request->status !== 'pending') {
                throw ValidationException::withMessages(['request' => 'Cette demande a déjà été traitée.']);
            }
            DB::table('finance_disbursement_requests')->where('id', $request->id)->update([
                'status' => 'rejected', 'decided_by' => $director->id, 'decided_at' => now(), 'decision_note' => $note, 'updated_at' => now(),
            ]);
            $this->audit($director, 'disbursement_funding_rejected', ['status' => 'pending'], ['status' => 'rejected', 'reference' => $request->reference], $note);
            User::query()->find($request->requested_by)?->notify(new FinanceWorkflowNotification(
                'Demande d’approvisionnement refusée',
                'Le DG a refusé la demande '.$request->reference.' : '.$note,
                route('finance.disbursement.index'),
                'block',
            ));
        });
    }

    public function cancel(User $cashier, int $requestId): void
    {
        DB::transaction(function () use ($cashier, $requestId): void {
            $request = DB::table('finance_disbursement_requests')->lockForUpdate()->find($requestId);
            abort_unless($request && (int) $request->requested_by === (int) $cashier->id, 404);
            if ($request->status !== 'pending') {
                throw ValidationException::withMessages(['request' => 'Cette demande a déjà été traitée.']);
            }
            DB::table('finance_disbursement_requests')->where('id', $request->id)->update(['status' => 'cancelled', 'decided_at' => now(), 'updated_at' => now()]);
            $this->audit($cashier, 'disbursement_funding_cancelled', ['status' => 'pending'], ['status' => 'cancelled', 'reference' => $request->reference], null);
        });
    }

    private function assertAmount(int $amount): void
    {
        if ($amount < 1) {
            throw ValidationException::withMessages(['amount' => 'Le montant doit être supérieur à zéro.']);
        }
    }

    private function audit(User $actor, string $action, ?array $before, array $after, ?string $reason): void
    {
        DB::table('finance_audit_events')->insert([
            'subject_type' => 'FinanceDisbursementCash',
            'subject_id' => 0,
            'action' => $action,
            'before_values' => $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            'after_values' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'reason' => $reason ? Str::limit($reason, 990) : null,
            'user_id' => $actor->id,
            'created_at' => now(),
        ]);
    }
}
