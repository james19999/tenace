<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('finance_expense_requests')
            ->whereIn('status', ['awaiting_finance', 'awaiting_director'])
            ->where('approval_route', '<>', 'director_direct')
            ->update([
                'status' => 'awaiting_director',
                'approval_route' => 'director_only',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Previous approval routes cannot be reconstructed after consolidating
        // accountant and director queues into the director-only workflow.
    }
};
