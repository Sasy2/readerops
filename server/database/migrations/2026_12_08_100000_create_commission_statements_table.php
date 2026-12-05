<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A-48, D-33: one commission statement per distributor per month, built from verified
 * commission lines only (App\Commission\StatementGenerator). A statement is a money record:
 * the database refuses to delete one or to change what it adds up to, so its totals stay as
 * generated. Columns added later for paying it (#52) may still change.
 */
return new class extends Migration
{
    private const NO_DELETE = 'commission statements are never deleted (A-48)';

    private const NO_CHANGE = 'the totals of a commission statement never change once generated (A-48)';

    public function up(): void
    {
        Schema::create('commission_statements', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('distributor_id')->constrained('profiles');
            // `YYYY-MM`: sorts in date order, and compares the same on Postgres and SQLite.
            $table->char('month', 7);
            $table->unsignedInteger('line_count');
            // Whole pesewas, as everywhere in the API, so totals never pick up rounding.
            $table->unsignedBigInteger('total_pesewas');
            $table->timestamps();

            // X-06: one per distributor per month, however often the generator runs.
            $table->unique(['distributor_id', 'month']);
        });

        // UPDATE OF fires only when one of these columns is written, so #52 can still
        // record a payment on the row.
        $frozen = 'distributor_id, month, line_count, total_pesewas';

        match (DB::getDriverName()) {
            'pgsql' => DB::unprepared("
                CREATE FUNCTION commission_statements_reject() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN RAISE EXCEPTION '%', TG_ARGV[0]; END $$;
                CREATE TRIGGER commission_statements_no_delete BEFORE DELETE ON commission_statements
                    FOR EACH ROW EXECUTE FUNCTION commission_statements_reject('".self::NO_DELETE."');
                CREATE TRIGGER commission_statements_no_change BEFORE UPDATE OF $frozen ON commission_statements
                    FOR EACH ROW EXECUTE FUNCTION commission_statements_reject('".self::NO_CHANGE."');
            "),
            'sqlite' => DB::unprepared("
                CREATE TRIGGER commission_statements_no_delete BEFORE DELETE ON commission_statements
                    BEGIN SELECT RAISE(ABORT, '".self::NO_DELETE."'); END;
                CREATE TRIGGER commission_statements_no_change BEFORE UPDATE OF $frozen ON commission_statements
                    BEGIN SELECT RAISE(ABORT, '".self::NO_CHANGE."'); END;
            "),
        };
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_statements');

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP FUNCTION IF EXISTS commission_statements_reject()');
        }
    }
};
