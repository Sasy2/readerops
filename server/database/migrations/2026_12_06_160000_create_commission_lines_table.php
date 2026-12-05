<?php

use App\Enums\CommissionKind;
use App\Enums\CommissionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * X-05, A-49: what a distributor earns for a sale. A line exists only for a sale the server
 * accepted, one per sale, created with it, and only for the distributor who made the sale. The
 * amount is the rate in force when the sale was accepted, in whole pesewas, so a later change
 * of rates never rewrites what was earned.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('sale_id')->unique()->constrained('sales');
            $table->foreignUuid('distributor_id')->constrained('profiles');
            $table->enum('kind', array_column(CommissionKind::cases(), 'value'));
            $table->unsignedInteger('amount_pesewas');
            $table->enum('status', array_column(CommissionStatus::cases(), 'value'));
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['distributor_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_lines');
    }
};
