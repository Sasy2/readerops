<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * S-89, S-90: the lens power the server's fit check confirmed, so a sale can be checked
 * against it and store it as the recommended power. Null unless the outcome is a BUY. Only
 * the server writes it, when the screening is stored. Adding a column doesn't rebuild the
 * table, so the append-only triggers (S-107) stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screenings', function (Blueprint $table): void {
            $table->decimal('fit_power', 4, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('screenings', function (Blueprint $table): void {
            $table->dropColumn('fit_power');
        });
    }
};
