<?php

namespace Tests\Feature;

use App\Enums\ProtocolStatus;
use App\Models\ProtocolVersion;
use Database\Seeders\ProtocolVersionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-08 to A-14, A-68 to A-83: the screening protocol is versioned data. Drafts are edited,
 * a version is published only with a reviewer, a published version never changes, and the
 * version published last is the active one.
 */
class ProtocolVersionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_creates_a_draft_and_it_is_audited(): void
    {
        $admin = $this->actingAsAdmin();

        $id = $this->postJson('/api/admin/protocol-versions', $this->protocol(['version' => '1.1.0']))
            ->assertCreated()
            ->assertJsonPath('data.version', '1.1.0')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.impairment_logmar', 0.27)
            ->assertJsonPath('data.ladder.10', ['n' => 'N6', 'logmar' => 0.27])
            ->assertJsonPath('data.reviewer_name', null)
            ->json('data.id');

        $this->assertDatabaseHas('protocol_versions', ['id' => $id, 'created_by' => $admin->id]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id, 'action' => 'created', 'entity_type' => 'protocol_versions', 'entity_id' => (string) $id,
        ]);
    }

    public function test_a_draft_that_the_screening_cannot_run_is_refused(): void
    {
        $this->actingAsAdmin();
        ProtocolVersion::factory()->create(['version' => '1.0.0']);

        $ladder = ProtocolVersionSeeder::DEFAULTS['ladder'];
        $ladder[3]['logmar'] = 1.5; // larger than the level before it

        $this->postJson('/api/admin/protocol-versions', $this->protocol([
            'version' => '1.0.0',
            'min_age' => 16,
            'ladder' => $ladder,
            'pass_mark' => 6,
            'start_level_index' => 12,
            'power_max' => 0.5,
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonValidationErrors(['version', 'min_age', 'pass_mark', 'power_max'], 'error.details');

        // The checks across fields run once each field is valid on its own.
        $this->postJson('/api/admin/protocol-versions', $this->protocol([
            'ladder' => $ladder,
            'start_level_index' => 12,
            'age_to_power' => [['from' => 35, 'to' => 50, 'power' => 1.0], ['from' => 45, 'to' => 60, 'power' => 3.5]],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ladder.3.logmar', 'start_level_index', 'age_to_power.1.from', 'age_to_power.1.power'], 'error.details');

        $this->assertDatabaseCount('protocol_versions', 1);
    }

    public function test_an_admin_edits_a_draft(): void
    {
        $this->actingAsAdmin();
        $draft = ProtocolVersion::factory()->create(['version' => '1.1.0']);

        $this->putJson("/api/admin/protocol-versions/{$draft->id}", $this->protocol(['version' => '1.1.0', 'min_age' => 40]))
            ->assertOk()
            ->assertJsonPath('data.min_age', 40);

        $this->assertSame(40, $draft->fresh()->min_age);
        $this->assertDatabaseHas('audit_logs', ['action' => 'updated', 'entity_id' => (string) $draft->id]);
    }

    public function test_a_published_version_cannot_be_edited(): void
    {
        $this->actingAsAdmin();
        $published = ProtocolVersion::factory()->published()->create(['version' => '1.0.0']);

        $this->putJson("/api/admin/protocol-versions/{$published->id}", $this->protocol(['version' => '1.0.0', 'min_age' => 40]))
            ->assertConflict()
            ->assertJsonPath('error.code', 'conflict');

        $this->assertSame(35, $published->fresh()->min_age);
    }

    public function test_the_database_refuses_to_change_or_delete_a_published_version(): void
    {
        $published = ProtocolVersion::factory()->published()->create();
        $draft = ProtocolVersion::factory()->create();

        // Bulk queries skip the model, so only the database stops them.
        $this->assertThrows(
            fn () => ProtocolVersion::whereKey($published->id)->update(['min_age' => 40]),
            QueryException::class,
            'never changes (A-68)',
        );
        $this->assertThrows(
            fn () => ProtocolVersion::whereKey($published->id)->delete(),
            QueryException::class,
            'never changes (A-68)',
        );
        $this->assertSame(35, $published->fresh()->min_age);

        // Drafts stay editable.
        ProtocolVersion::whereKey($draft->id)->update(['min_age' => 40]);
        $this->assertSame(40, $draft->fresh()->min_age);
    }

    public function test_publishing_without_a_reviewer_fails(): void
    {
        $this->actingAsAdmin();
        $draft = ProtocolVersion::factory()->create();

        $this->postJson("/api/admin/protocol-versions/{$draft->id}/publish", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reviewer_name', 'reviewed_on'], 'error.details');

        $this->postJson("/api/admin/protocol-versions/{$draft->id}/publish", [
            'reviewer_name' => 'Ama Mensah',
            'reviewed_on' => now()->addDay()->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reviewed_on'], 'error.details');

        $this->assertSame(ProtocolStatus::Draft, $draft->fresh()->status);
        $this->assertNull(ProtocolVersion::active());
    }

    public function test_the_active_version_changes_after_publish(): void
    {
        $admin = $this->actingAsAdmin();
        $current = ProtocolVersion::factory()->published()->create(['version' => '1.0.0', 'published_at' => now()->subWeek()]);
        $draft = ProtocolVersion::factory()->create(['version' => '1.1.0', 'min_age' => 40]);

        $this->getJson('/api/protocol/active')->assertOk()->assertJsonPath('data.version', '1.0.0');
        $before = $current->fresh()->getAttributes();

        $this->postJson("/api/admin/protocol-versions/{$draft->id}/publish", [
            'reviewer_name' => 'Ama Mensah',
            'reviewed_on' => '2026-12-01',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.reviewer_name', 'Ama Mensah')
            ->assertJsonPath('data.reviewed_on', '2026-12-01')
            ->assertJsonPath('data.published_by', $admin->id);

        $this->getJson('/api/protocol/active')
            ->assertOk()
            ->assertJsonPath('data.version', '1.1.0')
            ->assertJsonPath('data.min_age', 40);

        // The old version is untouched: only its derived is_active flag moves.
        $this->assertSame($before, $current->fresh()->getAttributes());
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'updated', 'entity_id' => (string) $draft->id]);
    }

    public function test_a_version_is_published_only_once(): void
    {
        $this->actingAsAdmin();
        $published = ProtocolVersion::factory()->published()->create();

        $this->postJson("/api/admin/protocol-versions/{$published->id}/publish", [
            'reviewer_name' => 'Someone Else',
            'reviewed_on' => '2026-12-01',
        ])->assertConflict();

        $this->assertNotSame('Someone Else', $published->fresh()->reviewer_name);
    }

    public function test_the_history_lists_every_version_newest_first_with_exactly_one_active(): void
    {
        $this->actingAsAdmin();
        ProtocolVersion::factory()->published()->create(['version' => '1.0.0', 'created_at' => now()->subWeeks(2), 'published_at' => now()->subWeeks(2)]);
        ProtocolVersion::factory()->published()->create(['version' => '1.1.0', 'created_at' => now()->subWeek(), 'published_at' => now()->subWeek()]);
        ProtocolVersion::factory()->create(['version' => '1.2.0']);

        $response = $this->getJson('/api/admin/protocol-versions')
            ->assertOk()
            ->assertJsonPath('data.*.version', ['1.2.0', '1.1.0', '1.0.0'])
            ->assertJsonPath('data.*.is_active', [false, true, false]);

        $this->assertNotNull($response->json('data.1.reviewer_name'));
    }

    public function test_an_admin_sees_one_version(): void
    {
        $this->actingAsAdmin();
        $draft = ProtocolVersion::factory()->create(['version' => '1.1.0']);

        $this->getJson("/api/admin/protocol-versions/{$draft->id}")->assertOk()->assertJsonPath('data.version', '1.1.0');
        $this->getJson('/api/admin/protocol-versions/999')->assertNotFound();
    }

    public function test_a_distributor_reads_the_active_protocol_but_cannot_manage_versions(): void
    {
        $this->actingAsDistributor();
        ProtocolVersion::factory()->published()->create(['version' => '1.0.0']);

        $this->getJson('/api/protocol/active')
            ->assertOk()
            ->assertJsonPath('data.version', '1.0.0')
            ->assertJsonPath('data.red_flags.0', 'Do you have diabetes?')
            ->assertJsonMissingPath('data.published_by');

        $this->getJson('/api/admin/protocol-versions')->assertForbidden();
        $this->postJson('/api/admin/protocol-versions', $this->protocol())->assertForbidden();
    }

    public function test_there_is_no_active_protocol_until_one_is_published(): void
    {
        $this->actingAsDistributor();
        $this->seed(ProtocolVersionSeeder::class);

        $this->getJson('/api/protocol/active')->assertNotFound()->assertJsonPath('error.code', 'not_found');
    }

    public function test_a_signed_out_request_cannot_read_the_protocol(): void
    {
        $this->getJson('/api/protocol/active')->assertUnauthorized();
    }

    public function test_the_seeded_defaults_are_a_valid_draft(): void
    {
        $this->seed(ProtocolVersionSeeder::class);
        $this->seed(ProtocolVersionSeeder::class); // running it again adds nothing

        $seeded = ProtocolVersion::sole();
        $this->assertSame('1.0.0', $seeded->version);
        $this->assertSame(ProtocolStatus::Draft, $seeded->status);
        $this->assertSame(35, $seeded->min_age);

        $this->actingAsAdmin();
        $this->postJson('/api/admin/protocol-versions', $this->protocol(['version' => '1.0.1']))->assertCreated();
    }

    /**
     * A whole protocol body: the v1.0.0 defaults with the given changes.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function protocol(array $changes = []): array
    {
        return [...ProtocolVersionSeeder::DEFAULTS, 'version' => '9.9.9', ...$changes];
    }
}
