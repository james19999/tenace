<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('year_end_rewards', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('campaign_year');
            $table->foreignId('employee_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 40);
            $table->unsignedInteger('envelope_amount')->default(0);
            $table->boolean('has_food_package')->default(false);
            $table->boolean('has_retreat')->default(false);
            $table->boolean('has_leave')->default(true);
            $table->string('other_benefits', 500)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('envelope_delivered_at')->nullable();
            $table->foreignId('envelope_delivered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('food_delivered_at')->nullable();
            $table->foreignId('food_delivered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('retreat_confirmed_at')->nullable();
            $table->foreignId('retreat_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['campaign_year', 'employee_id'], 'year_end_reward_once');
            $table->index(['campaign_year', 'category'], 'year_end_reward_category_idx');
        });

        Schema::create('year_end_reward_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('campaign_year');
            $table->foreignId('reward_id')->nullable()->constrained('year_end_rewards')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->string('reason', 1000)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['campaign_year', 'created_at'], 'year_end_reward_event_year_idx');
        });

        Schema::create('year_end_reward_settings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('campaign_year')->primary();
            $table->timestamp('reveal_at')->nullable();
            $table->json('delegate_user_ids')->nullable();
            $table->text('practical_info')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('year_end_reward_settings');
        Schema::dropIfExists('year_end_reward_events');
        Schema::dropIfExists('year_end_rewards');
    }
};
