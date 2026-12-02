<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Example feature test that touches the database: copy this pattern (see CONTRIBUTING.md >
 * How we test). Tests run on in-memory SQLite, migrated fresh, and every test starts empty.
 */
class TestDatabaseTest extends TestCase
{
    // Migrates once per run, then wraps each test in a transaction that is rolled back.
    use RefreshDatabase;

    public function test_tests_run_on_in_memory_sqlite(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_factories_create_records_in_the_migrated_schema(): void
    {
        // Arrange: build data with factories, never by hand-written SQL.
        $user = User::factory()->create(['name' => 'Ama Mensah']);

        // Assert on the database state.
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Ama Mensah']);
    }

    public function test_each_test_starts_with_an_empty_database(): void
    {
        $this->assertDatabaseCount('users', 0);
    }
}
