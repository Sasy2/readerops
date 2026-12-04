<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-37: outreach activities an admin logs to build demand for near vision screening.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demand_activities', function (Blueprint $table): void {
            $table->id();
            $table->date('activity_date');
            // Free text until regions and communities exist (#19, #20).
            $table->string('area', 120);
            $table->unsignedInteger('people_reached');
            $table->foreignUuid('logged_by')->constrained('profiles');
            $table->timestamps();

            $table->index('activity_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demand_activities');
    }
};
