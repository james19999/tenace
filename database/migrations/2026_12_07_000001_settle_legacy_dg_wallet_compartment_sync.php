<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Avant le transfert manuel, chaque visite du portefeuille du DG y copiait
 * automatiquement le solde du compartiment « Rémunération du DG » sans rien
 * retirer du compartiment : l'argent était compté deux fois.
 *
 * Ce qui a déjà été copié est considéré comme transféré par le DG : l'argent
 * reste dans son portefeuille et le compartiment baisse d'autant. Il ne garde
 * que ce qui n'a jamais été copié ; les prochaines répartitions s'y ajoutent
 * et le DG les transfère lui-même.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_director_wallets')
            || ! Schema::hasColumn('finance_director_wallets', 'remuneration_compartment_synced_balance')
            || ! Schema::hasTable('finance_director_wallet_entries')) {
            return;
        }

        DB::transaction(function (): void {
            $wallets = DB::table('finance_director_wallets')->where('remuneration_compartment_synced_balance', '>', 0)->lockForUpdate()->get();

            foreach ($wallets as $wallet) {
                $this->recordAsTransfer($wallet);

                DB::table('finance_director_wallets')->where('id', $wallet->id)
                    ->update(['remuneration_compartment_synced_balance' => 0, 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        // Régularisation comptable : volontairement non réversible.
    }

    private function recordAsTransfer(object $wallet): void
    {
        $compartment = DB::table('finance_cash_compartments')->where('key', 'dg_remuneration')->first();
        $sourceKey = 'dg-wallet-legacy-sync:'.$wallet->id;
        if (! $compartment || DB::table('finance_cash_compartment_entries')->where('source_key', $sourceKey)->exists()) {
            return;
        }

        DB::table('finance_cash_compartment_entries')->insert([
            'compartment_id' => $compartment->id,
            'entry_type' => 'wallet_transfer',
            'amount' => (int) $wallet->remuneration_compartment_synced_balance,
            'source_key' => $sourceKey,
            'description' => 'Régularisation : montant déjà copié automatiquement dans le portefeuille du DG',
            'occurred_at' => now(),
            'created_by' => $wallet->user_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
