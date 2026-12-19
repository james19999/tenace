<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Expenses paid before the finance module existed (kept in Excel).
 * They feed the management reports only: they never touch the cash ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_historical_expense_imports', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->string('file_name', 190);
            $table->date('period_start');
            $table->date('period_end');
            $table->json('months');
            $table->unsignedInteger('line_count');
            $table->unsignedBigInteger('total_amount');
            $table->json('warnings')->nullable();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('finance_historical_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_id')->constrained('finance_historical_expense_imports')->cascadeOnDelete();
            $table->date('spent_on');
            $table->string('month_key', 7);
            $table->text('designation');
            $table->text('details')->nullable();
            $table->string('group_label', 255)->nullable();
            $table->string('unit_price', 60)->nullable();
            $table->string('quantity', 60)->nullable();
            $table->unsignedBigInteger('amount')->default(0);
            $table->boolean('is_heading')->default(false);
            $table->string('category', 80);
            $table->string('note', 255)->nullable();
            $table->string('sheet_name', 60);
            $table->unsignedInteger('source_row');
            $table->foreignId('category_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['spent_on', 'is_heading'], 'fin_hist_exp_date_idx');
            $table->index(['import_id', 'month_key'], 'fin_hist_exp_import_month_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_historical_expenses');
        Schema::dropIfExists('finance_historical_expense_imports');
    }
};
