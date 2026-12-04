<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-31, S-88, A-28: a customer who left because the lens power they needed was not in the
 * distributor's stock. One per screening, and one per idempotency key (X-06), so admins can see
 * which powers are missing where.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('walk_aways', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('idempotency_key')->unique();
            $table->foreignUuid('screening_id')->unique()->constrained('screenings');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignUuid('distributor_id')->constrained('profiles');
            // The power the customer needed that the distributor didn't have.
            $table->decimal('lens_power', 4, 2);
            // When the phone recorded it; it may sync later (D-36).
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['distributor_id', 'recorded_at']);
            $table->index(['lens_power', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('walk_aways');
    }
};
