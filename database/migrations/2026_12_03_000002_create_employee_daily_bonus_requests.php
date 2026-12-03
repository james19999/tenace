<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_daily_bonus_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('users')->restrictOnDelete();
            $table->date('bonus_date');
            $table->unsignedBigInteger('amount');
            $table->string('payout_method', 16);
            $table->string('status', 24)->default('requested');
            $table->dateTime('requested_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('handled_at')->nullable();
            $table->text('cashier_note')->nullable();
            $table->foreignId('finance_cash_movement_id')->nullable()->unique()->constrained('finance_cash_movements')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'bonus_date'], 'employee_daily_bonus_request_unique');
            $table->index(['status', 'requested_at'], 'employee_daily_bonus_request_queue_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_daily_bonus_requests');
    }
};
