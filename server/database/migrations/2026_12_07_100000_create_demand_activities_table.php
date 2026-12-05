<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-37: outreach that builds demand for screenings, e.g. a talk at a market or a church, logged
 * by admins: when, where, and roughly how many people it reached.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demand_activities', function (Blueprint $table): void {
            $table->id();
            $table->date('held_on');
            // The programme region, when the area is in one.
            $table->foreignId('region_id')->nullable()->constrained('regions');
            // Where it happened, as people name it, e.g. "Makola market".
            $table->string('area', 120);
            // An estimate: nobody counts heads at a market.
            $table->unsignedInteger('people_reached');
            $table->string('description', 1000)->nullable();
            $table->uuid('recorded_by')->nullable();
            $table->timestamps();

            $table->index('held_on');
            $table->index(['region_id', 'held_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demand_activities');
    }
};
