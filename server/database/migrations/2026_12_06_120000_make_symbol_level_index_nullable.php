<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * S-36, #210: a distance symbol has no ladder level. The distance check is one size (6/9 at
 * 3 m), not a step of the near ladder, and S-36 records it without one, so `level_index` is null
 * for `phase = distance`. Near, practice and fit symbols still always have one (S-68), which
 * StoreScreeningRequest enforces. A placeholder number would be a false level stored forever,
 * as the rows can never be updated (S-107).
 */
return new class extends Migration
{
    private const MESSAGE = 'screenings and screening symbols are append-only (S-107)';

    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE screening_symbols ALTER COLUMN level_index DROP NOT NULL');

            return;
        }

        // SQLite can only change a column by rebuilding the table, which drops its triggers.
        Schema::table('screening_symbols', function (Blueprint $table): void {
            $table->unsignedTinyInteger('level_index')->nullable()->change();
        });
        $this->appendOnlyOnSqlite();
    }

    /**
     * Fails once a distance symbol is stored with no level: the rows can't be changed (S-107).
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE screening_symbols ALTER COLUMN level_index SET NOT NULL');

            return;
        }

        Schema::table('screening_symbols', function (Blueprint $table): void {
            $table->unsignedTinyInteger('level_index')->nullable(false)->change();
        });
        $this->appendOnlyOnSqlite();
    }

    private function appendOnlyOnSqlite(): void
    {
        DB::unprepared("
            DROP TRIGGER IF EXISTS screening_symbols_no_update;
            DROP TRIGGER IF EXISTS screening_symbols_no_delete;
            CREATE TRIGGER screening_symbols_no_update BEFORE UPDATE ON screening_symbols
                BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
            CREATE TRIGGER screening_symbols_no_delete BEFORE DELETE ON screening_symbols
                BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
        ");
    }
};
