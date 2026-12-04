<?php

use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-58: one row per SMS with its delivery status. The person is identified by type and id;
 * the phone number and the text are never stored here (X-14).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('template');
            $table->enum('recipient_type', array_column(SmsRecipientType::cases(), 'value'));
            // A string so it fits both customer ids (#31) and profile UUIDs.
            $table->string('recipient_id');
            $table->enum('status', array_column(SmsStatus::cases(), 'value'))
                ->default(SmsStatus::Pending->value);
            $table->string('driver');
            $table->string('provider_message_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_type', 'recipient_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_messages');
    }
};
