<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-24: a distributor asks Eyecon for more pairs of one lens power. A request only records
 * the ask; stock moves later through allocation (#25).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('distributor_id')->constrained('profiles');
            $table->decimal('lens_power', 4, 2);
            $table->unsignedInteger('quantity');
            $table->string('note')->nullable();
            $table->timestamps();

            // Both lists read newest first: a distributor's own, and every request for admins.
            $table->index(['distributor_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_requests');
    }
};
