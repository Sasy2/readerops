<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * X-07, A-56: who changed what and when, written by the Auditable trait and never edited.
 */
return new class extends Migration
{
    private const MESSAGE = 'audit_logs is append-only (A-56)';

    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            // Null for changes made by the system (seeders, scheduled jobs). No foreign key:
            // its ON DELETE would have to update rows the triggers below forbid changing.
            $table->uuid('user_id')->nullable()->index();
            $table->string('action', 16)->index();
            // The table name, e.g. `profiles`, so no PHP class name leaks into the API.
            $table->string('entity_type');
            $table->string('entity_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['entity_type', 'entity_id']);
        });

        // A-56: the database itself refuses UPDATE and DELETE, for every role and every
        // query, not only the ones that go through the model.
        match (DB::getDriverName()) {
            'pgsql' => DB::unprepared("
                CREATE FUNCTION audit_logs_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
                BEGIN RAISE EXCEPTION '".self::MESSAGE."'; END $$;
                CREATE TRIGGER audit_logs_append_only BEFORE UPDATE OR DELETE ON audit_logs
                    FOR EACH ROW EXECUTE FUNCTION audit_logs_append_only();
            "),
            'sqlite' => DB::unprepared("
                CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs
                    BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
                CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs
                    BEGIN SELECT RAISE(ABORT, '".self::MESSAGE."'); END;
            "),
        };
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP FUNCTION IF EXISTS audit_logs_append_only()');
        }
    }
};
