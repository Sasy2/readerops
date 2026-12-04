<?php

use App\Enums\ProtocolStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A-08 to A-14, A-68 to A-83: the screening protocol as data. Every number the screening
 * uses is a column here, never a constant in code (docs/test-protocol.md). A published
 * version is frozen: screenings name the version they ran under, so it must stay exactly
 * as it was. The active version is the one published last (ProtocolVersion::active()).
 */
return new class extends Migration
{
    private const MESSAGE = 'a published protocol version never changes (A-68)';

    public function up(): void
    {
        Schema::create('protocol_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('version', 20)->unique();
            $table->enum('status', array_column(ProtocolStatus::cases(), 'value'))
                ->default(ProtocolStatus::Draft->value);

            // A-08 (Q-02 open): youngest customer who may be screened.
            $table->unsignedSmallInteger('min_age');
            // A-09: [{from, to, power}], ages in years, power in dioptres.
            $table->json('age_to_power');
            // A-10: the red-flag questions, in the order they are asked.
            $table->json('red_flags');
            // A-11: a screening completed faster than this is flagged, in ms.
            $table->unsignedInteger('min_screening_ms');

            // A-69: [{n, logmar}], largest symbol to smallest.
            $table->json('ladder');
            $table->unsignedTinyInteger('symbols_per_level');      // A-70
            $table->unsignedTinyInteger('pass_mark');              // A-71
            $table->decimal('impairment_logmar', 4, 2);            // A-72
            $table->unsignedSmallInteger('near_distance_mm');      // A-73
            $table->decimal('test_field_margin_deg', 4, 2);        // ISO 8596 white field
            $table->unsignedTinyInteger('start_level_index');      // A-74
            $table->decimal('min_stroke_px', 4, 2);                // A-75 (Q-41 open)
            $table->unsignedSmallInteger('distance_check_mm');     // A-76
            $table->decimal('distance_check_logmar', 4, 2);        // A-77
            $table->decimal('power_min', 4, 2);                    // A-78, dioptres
            $table->decimal('power_max', 4, 2);
            $table->unsignedTinyInteger('fit_check_level_index');  // A-79
            $table->unsignedInteger('min_answer_ms');              // A-80
            $table->decimal('plausible_px_per_mm_min', 5, 2);      // A-82
            $table->decimal('plausible_px_per_mm_max', 5, 2);
            // S-42: the practice round before the ladder.
            $table->unsignedTinyInteger('practice_level_index');
            $table->unsignedTinyInteger('practice_symbols');
            $table->unsignedTinyInteger('practice_pass_mark');

            // A-68: set only when the version is published.
            $table->string('reviewer_name')->nullable();
            $table->date('reviewed_on')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            // Supabase user ids. No foreign key, like audit_logs: a published row can't be
            // touched by an ON DELETE action.
            $table->uuid('created_by')->nullable();
            $table->uuid('published_by')->nullable();
            $table->timestamps();
        });

        // A-68: the database itself refuses to change or delete a published version, for
        // every query, not only the ones that go through the model. Drafts stay editable.
        match (DB::getDriverName()) {
            'pgsql' => DB::unprepared("
                CREATE FUNCTION protocol_versions_frozen() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN
                    IF OLD.status = 'published' THEN RAISE EXCEPTION '".self::MESSAGE."'; END IF;
                    IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
                    RETURN NEW;
                END $$;
                CREATE TRIGGER protocol_versions_frozen BEFORE UPDATE OR DELETE ON protocol_versions
                    FOR EACH ROW EXECUTE FUNCTION protocol_versions_frozen();
            "),
            'sqlite' => DB::unprepared("
                CREATE TRIGGER protocol_versions_no_update BEFORE UPDATE ON protocol_versions
                    WHEN OLD.status = 'published'
                    BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
                CREATE TRIGGER protocol_versions_no_delete BEFORE DELETE ON protocol_versions
                    WHEN OLD.status = 'published'
                    BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
            "),
        };
    }

    public function down(): void
    {
        Schema::dropIfExists('protocol_versions');

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP FUNCTION IF EXISTS protocol_versions_frozen()');
        }
    }
};
