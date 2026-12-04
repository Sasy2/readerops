<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every change to a stock quantity, one row each, so any balance can be explained from its
 * history. Written by App\Stock\StockLedger in the same transaction as the change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 24)->index();
            $table->decimal('lens_power', 4, 2)->index();
            // Signed: positive adds pairs to the holder, negative takes them away.
            $table->integer('quantity');
            // Whose stock changed. Null is Eyecon's own store.
            $table->foreignUuid('distributor_id')->nullable()->constrained('profiles');
            // Who made the change; null for the system. No foreign key, as in audit_logs.
            $table->uuid('user_id')->nullable()->index();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
