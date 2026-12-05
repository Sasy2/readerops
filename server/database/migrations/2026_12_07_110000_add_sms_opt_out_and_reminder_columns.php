<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C-05 to C-08: when a customer replied STOP, and when each scheduled SMS was handed out, so
 * the daily jobs send it once and never again. Kept when personal data is deleted (#29): none
 * of these is personal data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            // C-07, C-08: set once by a STOP reply; App\Sms\SmsService never texts them after.
            $table->timestamp('sms_opted_out_at')->nullable();
        });

        Schema::table('referrals', function (Blueprint $table): void {
            // C-05: when the 7-day reminder was claimed for sending.
            $table->timestamp('reminder_sent_at')->nullable();
        });

        Schema::table('sales', function (Blueprint $table): void {
            // C-06: when the 30-day second-pair offer was claimed for sending.
            $table->timestamp('second_pair_offer_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn('sms_opted_out_at');
        });

        Schema::table('referrals', function (Blueprint $table): void {
            $table->dropColumn('reminder_sent_at');
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn('second_pair_offer_sent_at');
        });
    }
};
