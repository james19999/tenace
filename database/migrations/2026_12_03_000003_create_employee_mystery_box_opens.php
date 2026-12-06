<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_mystery_box_opens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('campaign_year');
            $table->timestamp('opened_at');
            $table->timestamps();
            $table->unique(['employee_id', 'campaign_year'], 'employee_mystery_box_open_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_mystery_box_opens');
    }
};
