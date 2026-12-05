<?php

namespace App\Commission;

use App\Models\CommissionLine;
use App\Models\CommissionStatement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * A-48: writes each distributor's commission statement for a month that is over, from
 * verified commission lines only. Idempotent (X-06): running it again for the same month
 * never adds a second statement or counts a line twice.
 */
class StatementGenerator
{
    public function __construct(private OpenCommission $openCommission) {}

    /**
     * @param  CarbonImmutable  $month  any day in the month; must be over
     * @return int the number of statements created
     */
    public function generate(CarbonImmutable $month): int
    {
        $distributorIds = $this->openCommission->verifiedThrough($month)
            ->distinct()
            ->pluck('distributor_id');

        $created = 0;
        foreach ($distributorIds as $distributorId) {
            // One transaction per distributor: a failure never leaves a statement without its
            // lines, the statements already made stay, and a rerun picks up the rest (X-06).
            $created += DB::transaction(fn (): int => $this->generateFor($distributorId, $month));
        }

        return $created;
    }

    /**
     * @return int 1 when a statement was created, 0 when there was nothing to do
     */
    private function generateFor(string $distributorId, CarbonImmutable $month): int
    {
        $monthKey = $month->format('Y-m');

        // Lock the lines first: a run at the same time waits here, then finds them taken.
        $lines = $this->openCommission->verifiedThrough($month)
            ->where('distributor_id', $distributorId)
            ->lockForUpdate()
            ->get(['id', 'amount_pesewas']);

        $alreadyGenerated = CommissionStatement::where('distributor_id', $distributorId)
            ->where('month', $monthKey)
            ->exists();
        if ($lines->isEmpty() || $alreadyGenerated) {
            return 0;
        }

        $statement = CommissionStatement::create([
            'distributor_id' => $distributorId,
            'month' => $monthKey,
            'line_count' => $lines->count(),
            'total_pesewas' => $lines->sum('amount_pesewas'),
        ]);

        // whereNull again, so a line someone else just took can't be counted twice.
        $attached = CommissionLine::whereKey($lines->modelKeys())
            ->whereNull('statement_id')
            ->update(['statement_id' => $statement->id]);
        if ($attached !== $lines->count()) {
            throw new RuntimeException("Commission lines changed while statement {$statement->id} was generated.");
        }

        return 1;
    }
}
