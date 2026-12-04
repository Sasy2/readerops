<?php

use App\Enums\ScreeningOutcome;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * S-69, S-73: a null outcome means the server has not scored the screening. POST
 * /api/distributor/screenings (#32) stores screenings before the scorer exists (#33, #34);
 * once it does, every screening is scored in the same request that stores it, so null only
 * marks screenings stored before then. A placeholder outcome would be wrong forever, as the
 * rows can never be updated (S-107).
 */
return new class extends Migration
{
    private const MESSAGE = 'screenings and screening symbols are append-only (S-107)';

    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE screenings ALTER COLUMN outcome DROP NOT NULL, ALTER COLUMN outcome_reason DROP NOT NULL');

            return;
        }

        // SQLite can only change a column by rebuilding the table, which drops its triggers.
        Schema::table('screenings', function (Blueprint $table): void {
            $table->enum('outcome', array_column(ScreeningOutcome::cases(), 'value'))->nullable()->change();
            $table->string('outcome_reason', 32)->nullable()->change();
        });
        $this->appendOnlyOnSqlite();
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE screenings ALTER COLUMN outcome SET NOT NULL, ALTER COLUMN outcome_reason SET NOT NULL');

            return;
        }

        Schema::table('screenings', function (Blueprint $table): void {
            $table->enum('outcome', array_column(ScreeningOutcome::cases(), 'value'))->nullable(false)->change();
            $table->string('outcome_reason', 32)->nullable(false)->change();
        });
        $this->appendOnlyOnSqlite();
    }

    private function appendOnlyOnSqlite(): void
    {
        DB::unprepared("
            DROP TRIGGER IF EXISTS screenings_no_update;
            DROP TRIGGER IF EXISTS screenings_no_delete;
            CREATE TRIGGER screenings_no_update BEFORE UPDATE ON screenings
                BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
            CREATE TRIGGER screenings_no_delete BEFORE DELETE ON screenings
                BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
        ");
    }
};
