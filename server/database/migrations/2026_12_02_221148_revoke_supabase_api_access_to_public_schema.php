<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * X-08: Laravel's tables must not be reachable through Supabase's REST/GraphQL API.
 *
 * Supabase grants its API roles (`anon`, used with the public anon key, and `authenticated`,
 * any signed-in user) full rights on everything in `public`, including tables created
 * later. The client only ever talks to Laravel (docs/auth.md), so those rights would only
 * let anyone with the anon key read or wipe our data. This takes them away, now and for
 * every table later migrations create. `service_role` keeps its rights: its key is server only.
 */
return new class extends Migration
{
    private const API_ROLES = 'anon, authenticated';

    public function up(): void
    {
        if (! $this->isSupabase()) {
            return;
        }

        DB::unprepared(implode(";\n", [
            'REVOKE ALL ON ALL TABLES IN SCHEMA public FROM '.self::API_ROLES,
            'REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM '.self::API_ROLES,
            'REVOKE ALL ON ALL FUNCTIONS IN SCHEMA public FROM '.self::API_ROLES,
            // Tables, sequences and functions created later by the role running migrations.
            'ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON TABLES FROM '.self::API_ROLES,
            'ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON SEQUENCES FROM '.self::API_ROLES,
            'ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON FUNCTIONS FROM '.self::API_ROLES,
        ]));
    }

    public function down(): void
    {
        if (! $this->isSupabase()) {
            return;
        }

        // Restores Supabase's defaults, which expose every table again.
        DB::unprepared(implode(";\n", [
            'GRANT ALL ON ALL TABLES IN SCHEMA public TO '.self::API_ROLES,
            'GRANT ALL ON ALL SEQUENCES IN SCHEMA public TO '.self::API_ROLES,
            'GRANT ALL ON ALL FUNCTIONS IN SCHEMA public TO '.self::API_ROLES,
            'ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO '.self::API_ROLES,
            'ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO '.self::API_ROLES,
            'ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON FUNCTIONS TO '.self::API_ROLES,
        ]));
    }

    /**
     * Only Supabase's Postgres has these roles; the SQLite test database has no grants.
     */
    private function isSupabase(): bool
    {
        return DB::getDriverName() === 'pgsql'
            && DB::table('pg_roles')->whereIn('rolname', ['anon', 'authenticated'])->count() === 2;
    }
};
