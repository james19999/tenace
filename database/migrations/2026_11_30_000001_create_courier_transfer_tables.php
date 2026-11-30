<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_live_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('courier_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('accuracy_meters')->nullable();
            $table->unsignedSmallInteger('consent_scope_version')->default(1);
            $table->timestamp('recorded_at');
            $table->timestamps();
            $table->index('recorded_at');
        });

        Schema::create('courier_order_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('from_courier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_courier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('initiated_by')->constrained('users')->restrictOnDelete();
            $table->decimal('destination_latitude', 10, 7);
            $table->decimal('destination_longitude', 10, 7);
            $table->decimal('recipient_latitude', 10, 7);
            $table->decimal('recipient_longitude', 10, 7);
            $table->unsignedInteger('distance_meters');
            $table->string('reason', 500)->nullable();
            $table->timestamp('transferred_at');
            $table->timestamps();
            $table->index(['order_id', 'transferred_at']);
            $table->index(['to_courier_id', 'transferred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_order_transfers');
        Schema::dropIfExists('courier_live_locations');
    }
};
