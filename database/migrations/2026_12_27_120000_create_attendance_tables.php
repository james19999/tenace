<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_settings', function (Blueprint $table): void {
            $table->id();
            // Off until the DG turns it on, so deploying never locks the team out.
            $table->boolean('enabled')->default(false);
            // First day absences and lateness are counted (set when the DG first switches it on).
            $table->date('enabled_since')->nullable();
            $table->decimal('workplace_latitude', 10, 7);
            $table->decimal('workplace_longitude', 10, 7);
            $table->unsignedSmallInteger('radius_meters')->default(200);
            $table->unsignedSmallInteger('max_accuracy_meters')->default(100);
            $table->string('work_start', 5)->default('09:00');
            $table->string('work_end', 5)->default('19:00');
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(10);
            $table->unsignedTinyInteger('overtime_divisor')->default(4);
            $table->unsignedTinyInteger('working_days_per_month')->default(26);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('attendance_settings')->insert([
            'enabled' => false,
            'workplace_latitude' => 6.2081905,
            'workplace_longitude' => 1.1883556,
            'radius_meters' => 200,
            'max_accuracy_meters' => 100,
            'work_start' => '09:00',
            'work_end' => '19:00',
            'late_tolerance_minutes' => 10,
            'overtime_divisor' => 4,
            'working_days_per_month' => 26,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('attendance_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('work_date');
            $table->timestamp('check_in_at')->nullable();
            $table->decimal('check_in_latitude', 10, 7)->nullable();
            $table->decimal('check_in_longitude', 10, 7)->nullable();
            $table->unsignedInteger('check_in_accuracy')->nullable();
            $table->unsignedInteger('check_in_distance')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->decimal('check_out_latitude', 10, 7)->nullable();
            $table->decimal('check_out_longitude', 10, 7)->nullable();
            $table->unsignedInteger('check_out_accuracy')->nullable();
            $table->unsignedInteger('check_out_distance')->nullable();
            $table->boolean('check_out_auto')->default(false);
            // Raw minutes; tolerance and DG validation are applied when pay is computed.
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('overtime_minutes')->default(0);
            // Overtime only reaches the salary once the DG validates it.
            $table->string('overtime_status', 20)->nullable(); // pending, approved, rejected
            $table->unsignedSmallInteger('overtime_approved_minutes')->default(0);
            $table->foreignId('overtime_decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('overtime_decided_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'work_date']);
            $table->index('work_date');
        });

        Schema::create('attendance_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('work_date');
            $table->string('kind', 20); // check_in, check_out, order_mode
            $table->string('result', 30); // accepted, too_far, low_accuracy, not_mobile, order_mode
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('accuracy')->nullable();
            $table->unsignedInteger('distance')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['work_date', 'user_id']);
        });

        Schema::create('attendance_leaves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'starts_on', 'ends_on']);
        });

        Schema::create('attendance_open_sundays', function (Blueprint $table): void {
            $table->id();
            $table->date('work_date')->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attendance_late_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('work_date');
            $table->string('arrive_by', 5); // HH:MM, no lateness counted before this time
            $table->string('reason', 500);
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'work_date']);
            $table->index('status');
        });

        Schema::create('attendance_monthly_awards', function (Blueprint $table): void {
            $table->id();
            $table->date('month')->unique(); // first day of the month
            $table->unsignedInteger('prize_amount');
            $table->string('prize_label', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attendance_award_winners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('award_id')->constrained('attendance_monthly_awards')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('share_amount');
            $table->unsignedSmallInteger('absences')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->timestamps();
            $table->unique(['award_id', 'user_id']);
        });

        Schema::table('employee_profiles', function (Blueprint $table): void {
            // null = default by role, true/false = DG override.
            $table->boolean('attendance_required')->nullable()->after('salary_effective_from');
        });
    }

    public function down(): void
    {
        Schema::table('employee_profiles', function (Blueprint $table): void {
            $table->dropColumn('attendance_required');
        });
        Schema::dropIfExists('attendance_award_winners');
        Schema::dropIfExists('attendance_monthly_awards');
        Schema::dropIfExists('attendance_late_permissions');
        Schema::dropIfExists('attendance_open_sundays');
        Schema::dropIfExists('attendance_leaves');
        Schema::dropIfExists('attendance_attempts');
        Schema::dropIfExists('attendance_days');
        Schema::dropIfExists('attendance_settings');
    }
};
