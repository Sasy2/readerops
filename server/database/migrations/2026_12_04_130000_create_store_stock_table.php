<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-18, A-24: the stock Eyecon holds in its own store, one row per lens power, with the
 * low-stock threshold for that power.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_stock', function (Blueprint $table): void {
            $table->id();
            // Dioptres, e.g. 2.25. Exact decimal, never a float, so 2.25 is always 2.25.
            $table->decimal('lens_power', 4, 2)->unique();
            $table->unsignedInteger('quantity')->default(0);
            // A-24: a distributor holding fewer pairs of this power is low (A-25). Null: no alert.
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_stock');
    }
};
