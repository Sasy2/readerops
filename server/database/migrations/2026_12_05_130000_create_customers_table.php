<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C-02, X-14, X-15: the people screened. The phone number is encrypted at rest (X-14), so a
 * keyed hash of it carries the uniqueness and the "returning customer" lookup. Name and phone
 * can be cleared when a customer asks for their personal data to be deleted (#29); the rest
 * stays for anonymous statistics.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            // Laravel `encrypted` cast with APP_KEY: ciphertext, so text, not a short string.
            $table->text('phone')->nullable();
            // HMAC-SHA256 of the +233XXXXXXXXX number (App\Models\Customer::phoneHash). Unique:
            // one customer per phone. Null after #29 deletes the phone.
            $table->char('phone_hash', 64)->nullable()->unique();
            $table->string('name', 120)->nullable();
            $table->date('date_of_birth');
            $table->enum('sex', ['female', 'male']);
            // The language the customer chose for the screening, e.g. `en`, `tw`.
            $table->string('language', 16);
            // X-15: when consent was recorded, and by which distributor.
            $table->timestamp('consented_at');
            $table->foreignUuid('distributor_id')->constrained('profiles');
            $table->timestamps();

            $table->index('distributor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
