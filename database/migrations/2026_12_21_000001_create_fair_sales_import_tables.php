<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fair_sales_imports', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('file_name', 180);
            $table->char('file_hash', 64)->unique();
            $table->foreignId('shop_location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->date('sale_date');
            $table->unsignedInteger('transaction_count');
            $table->unsignedInteger('line_count');
            $table->unsignedBigInteger('sales_total');
            $table->foreignId('imported_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('validated_at');
            $table->foreignId('validated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['shop_location_id', 'sale_date']);
        });

        Schema::create('fair_sales_import_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_id')->constrained('fair_sales_imports')->cascadeOnDelete();
            $table->string('source_reference', 100);
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('catalog_unit_price');
            $table->unsignedBigInteger('recorded_unit_price');
            $table->unsignedBigInteger('line_total');
            $table->string('payment_method', 40)->default('cash');
            $table->unsignedInteger('source_row');
            $table->timestamps();
            $table->index(['import_id', 'order_id']);
            $table->index(['product_id', 'source_row']);
            $table->unique(['source_reference', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fair_sales_import_lines');
        Schema::dropIfExists('fair_sales_imports');
    }
};
