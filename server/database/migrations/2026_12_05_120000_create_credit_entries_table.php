<?php

use App\Enums\CreditEntryType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-60 to A-67: what each distributor owes Eyecon for stock, as an append-only ledger. The
 * balance is the sum of `amount_pesewas`; no row is ever changed or deleted, so the history
 * (A-67) is always complete. Written only by App\Credit\CreditLedger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('distributor_id')->constrained('profiles');
            $table->enum('type', array_column(CreditEntryType::cases(), 'value'));
            // Whole pesewas, signed: a charge adds to what they owe, a repayment or return
            // takes it away. Never a float (see price_settings).
            $table->integer('amount_pesewas');
            // Charges and returns: the pairs and the unit cost they were valued at, fixed when
            // written so a later price change never rewrites an old debt.
            $table->unsignedInteger('quantity')->nullable();
            $table->unsignedInteger('unit_cost_pesewas')->nullable();
            // Charges: the confirmed allocation, and the day it must be paid (A-61).
            $table->foreignId('allocation_id')->nullable()->unique()->constrained('allocations');
            $table->date('due_on')->nullable();
            // Repayments: the day the cash was handed over (A-62).
            $table->date('paid_on')->nullable();
            // Supabase user id: the admin who received a repayment (A-63) or recorded a
            // return; null when the system wrote it. No foreign key, as in audit_logs.
            $table->uuid('recorded_by')->nullable();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['distributor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_entries');
    }
};
