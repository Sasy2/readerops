<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-15, A-16, A-17, A-59: the money values sales, commission and stock credit use. One row
 * (id 1) holds the current values; every change to it is in audit_logs (X-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_settings', function (Blueprint $table): void {
            $table->id();
            // Money is whole pesewas (GHS 1 = 100 pesewas) in integer columns, never a float:
            // 0.1 + 0.2 is not 0.3 in floating point, and commission and credit totals add up
            // many of these values. Nullable: there is no value until an admin sets one
            // (Q-05, Q-06 are open, so no default amount is invented here).
            $table->unsignedInteger('retail_price_pesewas')->nullable();
            $table->unsignedInteger('sale_commission_pesewas')->nullable();
            $table->unsignedInteger('second_pair_commission_pesewas')->nullable();
            $table->unsignedInteger('unit_cost_pesewas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_settings');
    }
};
