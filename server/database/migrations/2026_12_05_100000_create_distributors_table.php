<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A-01, A-02: what Eyecon records about a distributor beyond their login. One row per
 * distributor profile. Active or deactivated stays on profiles.status, which sign-in checks,
 * so it is not copied here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributors', function (Blueprint $table): void {
            $table->foreignUuid('profile_id')->primary()->constrained('profiles');
            // Nullable only for distributors registered before this table existed; new ones
            // always get a region.
            $table->foreignId('region_id')->nullable()->constrained('regions');
            $table->string('community', 120)->nullable();
            // A-03: set by an admin after training (#21).
            $table->date('trained_on')->nullable();
            $table->timestamps();

            $table->index('region_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distributors');
    }
};
