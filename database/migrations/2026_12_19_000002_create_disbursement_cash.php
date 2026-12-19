<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub general cash (« sous-caisse générale »): the DG funds it from the general
 * cash, and every payment is made from it. Each till now has its own count.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('finance_cash_closures', 'custody')) {
            Schema::table('finance_cash_closures', function (Blueprint $table): void {
                $table->string('custody', 24)->default('general_cash')->after('id');
            });
            Schema::table('finance_cash_closures', function (Blueprint $table): void {
                $table->dropUnique('finance_cash_closures_closing_date_unique');
                $table->unique(['custody', 'closing_date'], 'fin_cash_closure_custody_date_unique');
            });
        }

        if (! Schema::hasTable('finance_disbursement_requests')) {
            Schema::create('finance_disbursement_requests', function (Blueprint $table): void {
                $table->id();
                $table->string('reference', 32)->unique();
                $table->unsignedBigInteger('amount');
                $table->text('reason');
                $table->string('status', 20)->default('pending'); // pending, approved, rejected, cancelled
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->unsignedBigInteger('approved_amount')->nullable();
                $table->text('decision_note')->nullable();
                $table->foreignId('cash_movement_id')->nullable()->constrained('finance_cash_movements')->nullOnDelete();
                $table->timestamps();
                $table->index(['status', 'created_at'], 'fin_disb_req_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_disbursement_requests');
        if (Schema::hasColumn('finance_cash_closures', 'custody')) {
            Schema::table('finance_cash_closures', function (Blueprint $table): void {
                $table->dropUnique('fin_cash_closure_custody_date_unique');
                $table->unique('closing_date');
            });
            Schema::table('finance_cash_closures', fn (Blueprint $table) => $table->dropColumn('custody'));
        }
    }
};
