<?php

use App\Enums\ScreeningOutcome;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * S-107: screenings and the symbols shown in them, exactly as the phone observed them. Both
 * tables are append-only, enforced by the database: a trigger refuses every UPDATE and DELETE
 * for every role, and on Postgres the app's own user also loses the UPDATE and DELETE
 * privileges. A wrong screening is never corrected, only followed by a new one.
 */
return new class extends Migration
{
    private const MESSAGE = 'screenings and screening symbols are append-only (S-107)';

    private const TABLES = ['screenings', 'screening_symbols'];

    public function up(): void
    {
        Schema::create('screenings', function (Blueprint $table): void {
            // The id the phone gave the screening when it was saved offline (S-70).
            $table->uuid('id')->primary();
            // X-06: a retried sync carries the same key, so a screening is stored once.
            $table->uuid('idempotency_key')->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignUuid('distributor_id')->constrained('profiles');
            // The protocol the phone ran (A-13); the server scores with the same version.
            $table->string('protocol_version', 20);
            $table->foreign('protocol_version')->references('version')->on('protocol_versions');
            // S-04: pxPerMm, dpr, screen size, user agent, calibratedAt. Null if uncalibrated.
            $table->json('calibration')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            // Step name → when it started, for timing checks (A-11).
            $table->json('step_times');
            $table->boolean('brightness_confirmed');
            // Lux from the light sensor; null when the phone has none ("unknown").
            $table->unsignedInteger('ambient_lux')->nullable();
            $table->boolean('distance_string_confirmed');
            $table->boolean('near_string_confirmed');
            // [{question, answer}] in the order asked (A-10).
            $table->json('red_flag_answers');
            // [{power, clarity}] in the order tried.
            $table->json('fit_attempts');
            $table->decimal('recommended_power', 4, 2)->nullable();
            $table->decimal('chosen_power', 4, 2)->nullable();
            // S-73: what the phone showed as "pending check". Kept to compare, never trusted.
            $table->json('provisional_ladder')->nullable();
            $table->enum('provisional_outcome', array_column(ScreeningOutcome::cases(), 'value'))->nullable();
            $table->string('provisional_reason', 32)->nullable();
            // S-69: the server's outcome. Not null: the server scores a screening before it
            // stores it, and an append-only row could never be filled in later.
            $table->enum('outcome', array_column(ScreeningOutcome::cases(), 'value'));
            $table->string('outcome_reason', 32);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['customer_id', 'started_at']);
            $table->index(['distributor_id', 'started_at']);
            $table->index('outcome');
        });

        Schema::create('screening_symbols', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('screening_id')->constrained('screenings');
            $table->unsignedSmallInteger('sequence');
            $table->enum('phase', ['distance', 'practice', 'near', 'fit']);
            // Index into the protocol's ladder, and its N-point name and logMAR (A-69).
            $table->unsignedTinyInteger('level_index');
            $table->string('n', 10);
            $table->decimal('logmar', 4, 2);
            $table->string('eye', 8)->nullable();
            $table->boolean('pinhole')->nullable();
            $table->decimal('lens_power', 4, 2)->nullable();
            $table->enum('shown', ['up', 'right', 'down', 'left']);
            // Null when the symbol was not seen ("I can't see it"). No correctness column:
            // the server works that out (S-69).
            $table->enum('answered', ['up', 'right', 'down', 'left'])->nullable();
            $table->unsignedInteger('response_ms');
            $table->decimal('stroke_device_px', 6, 2);
            $table->timestamp('shown_at');

            $table->unique(['screening_id', 'sequence']);
        });

        match (DB::getDriverName()) {
            'pgsql' => $this->appendOnlyOnPostgres(),
            'sqlite' => $this->appendOnlyOnSqlite(),
        };
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_symbols');
        Schema::dropIfExists('screenings');

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP FUNCTION IF EXISTS screenings_append_only()');
        }
    }

    private function appendOnlyOnPostgres(): void
    {
        DB::unprepared("
            CREATE FUNCTION screenings_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN RAISE EXCEPTION '".self::MESSAGE."'; END $$;
        ");

        foreach (self::TABLES as $table) {
            DB::unprepared("
                CREATE TRIGGER {$table}_append_only BEFORE UPDATE OR DELETE ON {$table}
                    FOR EACH ROW EXECUTE FUNCTION screenings_append_only();
                REVOKE UPDATE, DELETE, TRUNCATE ON {$table} FROM CURRENT_USER;
            ");
        }
    }

    private function appendOnlyOnSqlite(): void
    {
        foreach (self::TABLES as $table) {
            DB::unprepared("
                CREATE TRIGGER {$table}_no_update BEFORE UPDATE ON {$table}
                    BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
                CREATE TRIGGER {$table}_no_delete BEFORE DELETE ON {$table}
                    BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
            ");
        }
    }
};
