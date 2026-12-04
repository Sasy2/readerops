<?php

use App\Enums\ReferralStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-45 to A-47: one referral per screening the server scored REFER (S-26), followed up until
 * an admin closes it. The scorer (#34) creates the rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table): void {
            $table->id();
            // One referral per screening, so a retried sync never raises two.
            $table->foreignUuid('screening_id')->unique()->constrained('screenings');
            $table->foreignId('customer_id')->constrained('customers');
            $table->enum('status', array_column(ReferralStatus::cases(), 'value'))
                ->default(ReferralStatus::Open->value);
            // A-46: the distributor who follows it up.
            $table->foreignUuid('assigned_to')->nullable()->constrained('profiles');
            $table->timestamp('assigned_at')->nullable();
            // Supabase user ids of admins. No foreign key, as in audit_logs.
            $table->uuid('assigned_by')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->uuid('closed_by')->nullable();
            $table->string('close_note')->nullable();
            // created_at is when it was raised (A-45: days since raised).
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['assigned_to', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
    }
};
