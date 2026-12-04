<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-29, A-33: a sale to a customer who already bought a pair is a second pair, which earns its
 * own commission (A-17). Set by the server when the sale is stored, never by the phone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->boolean('second_pair')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn('second_pair');
        });
    }
};
