<?php

namespace Tests\Feature;

use App\Models\CommissionLine;
use App\Models\CommissionStatement;
use App\Models\Profile;
use App\Models\Sale;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * A-48, D-33: one commission statement per distributor per month, from verified commission
 * only, generated idempotently (X-06), never deleted and never changed. D-32: this month's
 * pending vs verified. X-01: a distributor only ever sees their own statements.
 */
class CommissionStatementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-05 10:00:00'));
    }

    public function test_the_command_writes_last_months_statement_from_verified_commission_only(): void
    {
        $distributor = Profile::factory()->distributor()->create();
        $this->commissionLine($distributor, 1000, '2026-11-03 09:00:00');
        $this->commissionLine($distributor, 500, '2026-11-30 23:59:59');
        $this->commissionLine($distributor, 1000, null);                  // pending: not on a statement
        $current = $this->commissionLine($distributor, 1000, '2026-12-01 00:00:00'); // this month: not yet

        $this->artisan('commission:generate-statements')
            ->expectsOutput('Generated 1 statements for 2026-11.')
            ->assertSuccessful();

        $statement = CommissionStatement::sole();
        $this->assertSame($distributor->id, $statement->distributor_id);
        $this->assertSame('2026-11', $statement->month);
        $this->assertSame(2, $statement->line_count);
        $this->assertSame(1500, $statement->total_pesewas);
        $this->assertSame(2, $statement->lines()->count());
        $this->assertNull($current->fresh()->statement_id);
    }

    public function test_running_the_command_twice_never_adds_a_statement_or_counts_a_line_twice(): void
    {
        $distributor = Profile::factory()->distributor()->create();
        $this->commissionLine($distributor, 1000, '2026-11-10 12:00:00');

        $this->artisan('commission:generate-statements')->expectsOutput('Generated 1 statements for 2026-11.');
        $this->artisan('commission:generate-statements')->expectsOutput('Generated 0 statements for 2026-11.');

        $this->assertDatabaseCount('commission_statements', 1);
        $this->assertSame(1000, CommissionStatement::sole()->total_pesewas);
    }

    public function test_each_distributor_gets_their_own_statement(): void
    {
        $first = Profile::factory()->distributor()->create();
        $second = Profile::factory()->distributor()->create();
        $this->commissionLine($first, 1000, '2026-11-10 12:00:00');
        $this->commissionLine($second, 500, '2026-11-11 12:00:00');
        $this->commissionLine($second, 500, '2026-11-12 12:00:00');

        $this->artisan('commission:generate-statements')->expectsOutput('Generated 2 statements for 2026-11.');

        $this->assertSame(1000, CommissionStatement::where('distributor_id', $first->id)->sole()->total_pesewas);
        $this->assertSame(1000, CommissionStatement::where('distributor_id', $second->id)->sole()->total_pesewas);
    }

    public function test_a_distributor_with_no_verified_commission_gets_no_statement(): void
    {
        $this->commissionLine(Profile::factory()->distributor()->create(), 1000, null);

        $this->artisan('commission:generate-statements')->expectsOutput('Generated 0 statements for 2026-11.');

        $this->assertDatabaseCount('commission_statements', 0);
    }

    public function test_a_line_counts_in_the_month_it_was_verified_not_the_month_it_was_sold(): void
    {
        $distributor = Profile::factory()->distributor()->create();
        $line = $this->commissionLine($distributor, 1000, '2026-11-02 08:00:00');
        $line->sale->forceFill(['sold_at' => '2026-10-29 16:00:00'])->save();

        $this->artisan('commission:generate-statements', ['--month' => '2026-10'])
            ->expectsOutput('Generated 0 statements for 2026-10.');
        $this->artisan('commission:generate-statements')->expectsOutput('Generated 1 statements for 2026-11.');

        $this->assertSame('2026-11', CommissionStatement::sole()->month);
    }

    public function test_a_line_verified_after_its_months_statement_rolls_into_the_next_one(): void
    {
        $distributor = Profile::factory()->distributor()->create();
        $this->commissionLine($distributor, 1000, '2026-10-15 12:00:00');
        $this->artisan('commission:generate-statements', ['--month' => '2026-10']);
        // Verified in October but only stored after October's statement was made.
        $late = $this->commissionLine($distributor, 500, '2026-10-31 23:00:00');

        $this->artisan('commission:generate-statements', ['--month' => '2026-10'])
            ->expectsOutput('Generated 0 statements for 2026-10.');
        $this->artisan('commission:generate-statements')->expectsOutput('Generated 1 statements for 2026-11.');

        $october = CommissionStatement::where('month', '2026-10')->sole();
        $november = CommissionStatement::where('month', '2026-11')->sole();
        $this->assertSame(1000, $october->total_pesewas);
        $this->assertSame(500, $november->total_pesewas);
        $this->assertSame($november->id, $late->fresh()->statement_id);
    }

    public function test_the_command_refuses_a_month_that_is_not_over_or_badly_written(): void
    {
        $this->artisan('commission:generate-statements', ['--month' => '2026-12'])
            ->expectsOutput('2026-12 is not over yet.')
            ->assertFailed();
        $this->artisan('commission:generate-statements', ['--month' => '2026-13'])
            ->expectsOutput('Give the month as YYYY-MM, e.g. 2026-11.')
            ->assertFailed();

        $this->assertDatabaseCount('commission_statements', 0);
    }

    public function test_the_command_runs_on_the_first_of_every_month(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'commission:generate-statements'));

        $this->assertNotNull($event);
        $this->assertSame('0 1 1 * *', $event->expression);
    }

    public function test_a_generated_statement_is_audited(): void
    {
        $this->commissionLine(Profile::factory()->distributor()->create(), 1000, '2026-11-10 12:00:00');

        $this->artisan('commission:generate-statements');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => null,
            'action' => 'created',
            'entity_type' => 'commission_statements',
            'entity_id' => (string) CommissionStatement::sole()->id,
        ]);
    }

    public function test_the_database_refuses_to_delete_a_statement(): void
    {
        $statement = CommissionStatement::factory()->create();

        $this->expectException(QueryException::class);

        $statement->delete();
    }

    public function test_the_database_refuses_to_change_a_statements_totals(): void
    {
        $statement = CommissionStatement::factory()->create();

        $this->expectException(QueryException::class);

        $statement->update(['total_pesewas' => 999999]);
    }

    public function test_the_database_refuses_to_move_a_line_to_another_statement(): void
    {
        $distributor = Profile::factory()->distributor()->create();
        $this->commissionLine($distributor, 1000, '2026-11-10 12:00:00');
        $this->artisan('commission:generate-statements');
        $other = CommissionStatement::factory()->create(['distributor_id' => $distributor->id, 'month' => '2026-09']);

        $this->expectException(QueryException::class);

        CommissionLine::query()->update(['statement_id' => $other->id]);
    }

    public function test_a_distributor_lists_their_own_statements_newest_first_with_this_months_totals(): void
    {
        $distributor = $this->actingAsDistributor();
        CommissionStatement::factory()->create(['distributor_id' => $distributor->id, 'month' => '2026-10', 'line_count' => 1, 'total_pesewas' => 1000]);
        $november = CommissionStatement::factory()->create(['distributor_id' => $distributor->id, 'month' => '2026-11', 'line_count' => 3, 'total_pesewas' => 2500]);
        CommissionStatement::factory()->create(['month' => '2026-11']); // someone else's
        $this->commissionLine($distributor, 1000, '2026-12-02 12:00:00'); // verified this month
        $this->commissionLine($distributor, 500, null);                   // pending
        $this->commissionLine(Profile::factory()->distributor()->create(), 700, '2026-12-02 12:00:00');

        $this->getJson('/api/distributor/statements')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $november->id)
            ->assertJsonPath('data.0.month', '2026-11')
            ->assertJsonPath('data.0.line_count', 3)
            ->assertJsonPath('data.0.total_pesewas', 2500)
            ->assertJsonPath('data.1.month', '2026-10')
            ->assertJsonMissingPath('data.0.lines')
            ->assertJsonPath('this_month', ['month' => '2026-12', 'verified_pesewas' => 1000, 'pending_pesewas' => 500]);
    }

    public function test_a_distributor_with_no_statements_gets_an_empty_list(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/distributor/statements')
            ->assertOk()
            ->assertExactJson([
                'data' => [],
                'this_month' => ['month' => '2026-12', 'verified_pesewas' => 0, 'pending_pesewas' => 0],
            ]);
    }

    public function test_a_distributor_sees_one_statement_with_the_lines_it_adds_up(): void
    {
        $distributor = $this->actingAsDistributor();
        $line = $this->commissionLine($distributor, 1000, '2026-11-10 12:00:00');
        $this->artisan('commission:generate-statements');
        $statement = CommissionStatement::sole();

        $this->getJson("/api/distributor/statements/{$statement->id}")
            ->assertOk()
            ->assertJsonPath('data.total_pesewas', 1000)
            ->assertJsonCount(1, 'data.lines')
            ->assertJsonPath('data.lines.0.sale_id', $line->sale_id)
            ->assertJsonPath('data.lines.0.kind', 'sale')
            ->assertJsonPath('data.lines.0.amount_pesewas', 1000);
    }

    public function test_a_distributor_cannot_see_another_distributors_statement(): void
    {
        $this->actingAsDistributor();
        $theirs = CommissionStatement::factory()->create();

        $this->getJson("/api/distributor/statements/{$theirs->id}")->assertForbidden();
        $this->getJson('/api/distributor/statements')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_a_missing_statement_is_not_found(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/distributor/statements/999')->assertNotFound();
    }

    public function test_only_a_signed_in_distributor_can_list_statements(): void
    {
        $this->getJson('/api/distributor/statements')->assertUnauthorized();

        $this->actingAsAdmin();
        $this->getJson('/api/distributor/statements')->assertForbidden();
    }

    /**
     * A commission line on a new sale by the distributor: verified at the given time, or
     * pending when null.
     */
    private function commissionLine(Profile $distributor, int $amountPesewas, ?string $verifiedAt): CommissionLine
    {
        $sale = Sale::factory()->create(['distributor_id' => $distributor->id]);
        $factory = $verifiedAt === null ? CommissionLine::factory()->pending() : CommissionLine::factory();

        return $factory->create([
            'sale_id' => $sale->id,
            'distributor_id' => $distributor->id,
            'amount_pesewas' => $amountPesewas,
            'verified_at' => $verifiedAt,
        ]);
    }
}
