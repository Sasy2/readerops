<?php

use App\Enums\AllocationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-19, A-20, A-61: stock an admin sends to a distributor, one line per lens power. Nothing
 * moves when it is created (A-21): stock leaves the store only when the distributor confirms
 * what arrived (#39).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('distributor_id')->constrained('profiles');
            $table->enum('status', array_column(AllocationStatus::cases(), 'value'))
                ->default(AllocationStatus::Pending->value);
            // A-61: when the distributor must have paid for this stock.
            $table->date('repayment_due_on');
            $table->string('note')->nullable();
            // Supabase user id of the admin. No foreign key, as in audit_logs.
            $table->uuid('created_by')->nullable();
            // Set by #39 when the distributor confirms.
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['distributor_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('allocation_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('allocation_id')->constrained('allocations');
            $table->decimal('lens_power', 4, 2);
            // Pairs sent.
            $table->unsignedInteger('quantity');
            // D-23: pairs the distributor says arrived; set on confirm (#39).
            $table->unsignedInteger('received_quantity')->nullable();
            $table->timestamps();

            $table->unique(['allocation_id', 'lens_power']);
            $table->index('lens_power');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allocation_lines');
        Schema::dropIfExists('allocations');
    }
};
