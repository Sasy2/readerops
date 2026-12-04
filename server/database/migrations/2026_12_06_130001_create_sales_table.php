<?php

use App\Enums\PaymentMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-26 to D-30, S-89, S-90: a pair of readers sold against a same-day BUY screening. One
 * sale per screening, and one per idempotency key (X-06), so a retried sync sells nothing
 * twice. The stock movement that took the pair from the distributor's stock is linked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('idempotency_key')->unique();
            $table->foreignUuid('screening_id')->unique()->constrained('screenings');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignUuid('distributor_id')->constrained('profiles');
            // S-89: the power the fit confirmed, and the power that left the stock.
            $table->decimal('recommended_power', 4, 2);
            $table->decimal('sold_power', 4, 2);
            $table->enum('payment_method', array_column(PaymentMethod::cases(), 'value'));
            // When the phone recorded the sale; it may sync later (D-36).
            $table->timestamp('sold_at');
            $table->foreignId('stock_movement_id')->constrained('stock_movements');
            $table->timestamps();

            $table->index(['distributor_id', 'sold_at']);
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
