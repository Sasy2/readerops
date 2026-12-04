<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-57: the SMS texts admins have edited. A template with no row here uses its default
 * text (App\Enums\SmsTemplateKey::defaultBody), so nothing has to be seeded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $table): void {
            $table->id();
            // A string, not an enum column: a new template is a new enum case, not a migration.
            $table->string('key')->unique();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_templates');
    }
};
