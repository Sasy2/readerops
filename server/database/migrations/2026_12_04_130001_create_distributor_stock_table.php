<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-23, A-25: the stock each distributor holds, per lens power. Allocation (#25) and sales
 * change it; this ticket reads it for the totals and the low-stock alert.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributor_stock', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('distributor_id')->constrained('profiles');
            $table->decimal('lens_power', 4, 2);
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['distributor_id', 'lens_power']);
            $table->index('lens_power');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distributor_stock');
    }
};
