<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A-48, X-06: the statement a commission line was counted on. A line goes on one statement
 * at most, and the database refuses to move it once it is on one, so no line is ever paid
 * twice. Null while the line is pending or not yet on a statement.
 */
return new class extends Migration
{
    private const MESSAGE = 'a commission line on a statement stays on it (A-48, X-06)';

    public function up(): void
    {
        Schema::table('commission_lines', function (Blueprint $table): void {
            $table->foreignId('statement_id')->nullable()->index()->constrained('commission_statements');
        });

        match (DB::getDriverName()) {
            'pgsql' => DB::unprepared("
                CREATE FUNCTION commission_lines_keep_statement() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN RAISE EXCEPTION '".self::MESSAGE."'; END $$;
                CREATE TRIGGER commission_lines_keep_statement BEFORE UPDATE OF statement_id ON commission_lines
                    FOR EACH ROW WHEN (OLD.statement_id IS NOT NULL)
                    EXECUTE FUNCTION commission_lines_keep_statement();
            "),
            'sqlite' => DB::unprepared("
                CREATE TRIGGER commission_lines_keep_statement BEFORE UPDATE OF statement_id ON commission_lines
                    WHEN OLD.statement_id IS NOT NULL
                    BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
            "),
        };
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS commission_lines_keep_statement'.(DB::getDriverName() === 'pgsql' ? ' ON commission_lines' : ''));
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP FUNCTION IF EXISTS commission_lines_keep_statement()');
        }

        Schema::table('commission_lines', function (Blueprint $table): void {
            $table->dropForeign(['statement_id']);
            // SQLite won't drop a column an index still uses.
            $table->dropIndex(['statement_id']);
            $table->dropColumn('statement_id');
        });
    }
};
