<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_daily_shop_bonuses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_location_id')->constrained('stock_locations')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('users')->cascadeOnDelete();
            $table->date('bonus_date');
            $table->unsignedBigInteger('daily_target')->default(536000);
            $table->unsignedBigInteger('sales_total')->default(0);
            $table->unsignedSmallInteger('bonus_rate_basis_points')->default(0);
            $table->unsignedBigInteger('bonus_amount')->default(0);
            $table->boolean('target_reached')->default(false);
            $table->timestamps();
            $table->unique(['shop_location_id', 'employee_id', 'bonus_date'], 'employee_daily_shop_bonus_unique');
            $table->index(['employee_id', 'bonus_date'], 'employee_daily_bonus_employee_date_idx');
            $table->index(['shop_location_id', 'bonus_date'], 'employee_daily_bonus_shop_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_daily_shop_bonuses');
    }
};
