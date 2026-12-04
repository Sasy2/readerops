<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * S-108 to S-116, A-38 to A-43: why a screening or a distributor needs a person to look at
 * it. Flags never change an outcome. A flag about a distributor's pattern (A-39, A-40, A-42)
 * has no screening.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_flags', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('distributor_id')->constrained('profiles');
            $table->foreignUuid('screening_id')->nullable()->constrained('screenings');
            // App\Enums\QualityFlagType; a string, so a new flag type needs no migration.
            $table->string('type', 40);
            // What was seen, e.g. {"count": 3, "min_answer_ms": 300}. Never a name or phone.
            $table->json('detail')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['type', 'created_at']);
            $table->index(['distributor_id', 'created_at']);
            $table->index('screening_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_flags');
    }
};
