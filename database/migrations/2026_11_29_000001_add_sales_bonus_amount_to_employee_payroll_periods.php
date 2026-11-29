<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employee_payroll_periods', 'sales_bonus_amount')
            || ! Schema::hasColumn('employee_payroll_periods', 'sales_bonus_paid')) {
            Schema::table('employee_payroll_periods', function (Blueprint $table): void {
                if (! Schema::hasColumn('employee_payroll_periods', 'sales_bonus_amount')) {
                    $table->unsignedBigInteger('sales_bonus_amount')->default(0)->after('salary_amount');
                }
                if (! Schema::hasColumn('employee_payroll_periods', 'sales_bonus_paid')) {
                    $table->unsignedBigInteger('sales_bonus_paid')->default(0)->after('sales_bonus_amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employee_payroll_periods', 'sales_bonus_amount')
            || Schema::hasColumn('employee_payroll_periods', 'sales_bonus_paid')) {
            Schema::table('employee_payroll_periods', function (Blueprint $table): void {
                $columns = array_values(array_filter(['sales_bonus_amount', 'sales_bonus_paid'], fn (string $column): bool => Schema::hasColumn('employee_payroll_periods', $column)));
                if ($columns !== []) $table->dropColumn($columns);
            });
        }
    }
};
