<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Profile;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\AuditedRecord;
use Tests\TestCase;

/**
 * X-07, A-56: every change to an Auditable model writes a log row, and the log can't be changed.
 */
class AuditableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('audited_records', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('secret')->nullable();
            $table->timestamps();
        });
    }

    public function test_creating_a_record_logs_its_values_and_who_did_it(): void
    {
        $admin = Profile::factory()->admin()->create();
        Auth::setUser($admin);

        $record = AuditedRecord::create(['name' => 'Kumasi', 'secret' => 's3cret']);

        $log = AuditLog::sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('created', $log->action);
        $this->assertSame('audited_records', $log->entity_type);
        $this->assertSame((string) $record->id, $log->entity_id);
        $this->assertNull($log->old_values);
        // Hidden attributes and timestamps are never copied into the log.
        $this->assertEquals(['id' => $record->id, 'name' => 'Kumasi'], $log->new_values);
    }

    public function test_updating_a_record_logs_only_the_changed_fields(): void
    {
        $record = AuditedRecord::create(['name' => 'Kumasi']);

        $record->update(['name' => 'Accra']);

        $log = AuditLog::where('action', 'updated')->sole();
        $this->assertSame(['name' => 'Kumasi'], $log->old_values);
        $this->assertSame(['name' => 'Accra'], $log->new_values);
    }

    public function test_an_update_of_only_hidden_fields_is_not_logged(): void
    {
        $record = AuditedRecord::create(['name' => 'Kumasi']);

        $record->update(['secret' => 'new']);

        $this->assertSame(0, AuditLog::where('action', 'updated')->count());
    }

    public function test_deleting_a_record_logs_its_last_values(): void
    {
        $record = AuditedRecord::create(['name' => 'Kumasi']);

        $record->delete();

        $log = AuditLog::where('action', 'deleted')->sole();
        $this->assertEquals(['id' => $record->id, 'name' => 'Kumasi'], $log->old_values);
        $this->assertNull($log->new_values);
    }

    public function test_a_change_made_by_the_system_has_no_user(): void
    {
        AuditedRecord::create(['name' => 'Kumasi']);

        $this->assertNull(AuditLog::sole()->user_id);
    }

    public function test_the_database_refuses_to_update_a_log_row(): void
    {
        AuditedRecord::create(['name' => 'Kumasi']);

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->update(['action' => 'deleted']);
    }

    public function test_the_database_refuses_to_delete_a_log_row(): void
    {
        AuditedRecord::create(['name' => 'Kumasi']);

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->delete();
    }
}
