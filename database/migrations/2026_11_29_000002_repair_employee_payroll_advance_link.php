<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('finance_staff_advances', 'employee_payroll_payment_id')) {
            Schema::table('finance_staff_advances', function (Blueprint $table): void {
                $table->unsignedBigInteger('employee_payroll_payment_id')->nullable();
            });
        }

        $database = DB::connection()->getDatabaseName();
        $uniqueExists = DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', $database)
            ->where('TABLE_NAME', 'finance_staff_advances')
            ->where('COLUMN_NAME', 'employee_payroll_payment_id')
            ->where('NON_UNIQUE', 0)
            ->exists();

        if (! $uniqueExists) {
            Schema::table('finance_staff_advances', function (Blueprint $table): void {
                $table->unique('employee_payroll_payment_id', 'finance_staff_advances_payroll_payment_unique');
            });
        }

        $foreignKeyExists = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('CONSTRAINT_SCHEMA', $database)
            ->where('TABLE_NAME', 'finance_staff_advances')
            ->where('COLUMN_NAME', 'employee_payroll_payment_id')
            ->where('REFERENCED_TABLE_NAME', 'employee_payroll_payments')
            ->where('REFERENCED_COLUMN_NAME', 'id')
            ->exists();

        if (! $foreignKeyExists) {
            Schema::table('finance_staff_advances', function (Blueprint $table): void {
                $table->foreign('employee_payroll_payment_id', 'finance_staff_advances_payroll_payment_foreign')
                    ->references('id')->on('employee_payroll_payments')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Keep this repair in place on rollback: it restores a column required
        // by existing payroll queries and may contain historical payment links.
    }
};
