<?php

namespace App\Console\Commands;

use App\Commission\StatementGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * A-48: writes last month's commission statements, one per distributor with verified
 * commission. Runs monthly (routes/console.php). Safe to run again (X-06).
 */
#[Signature('commission:generate-statements {--month= : The month to generate, YYYY-MM; defaults to last month}')]
#[Description('Generate the commission statements for last month, from verified commission only (A-48)')]
class GenerateCommissionStatements extends Command
{
    public function handle(StatementGenerator $generator): int
    {
        $month = $this->month();
        if ($month === null) {
            $this->error('Give the month as YYYY-MM, e.g. 2026-11.');

            return self::INVALID;
        }

        // A month still running would leave out what is verified later in it.
        if ($month->greaterThanOrEqualTo(CarbonImmutable::now()->startOfMonth())) {
            $this->error("{$month->format('Y-m')} is not over yet.");

            return self::INVALID;
        }

        $created = $generator->generate($month);

        // A count only: the statements themselves are for the distributors and admins.
        $this->info("Generated $created statements for {$month->format('Y-m')}.");

        return self::SUCCESS;
    }

    /**
     * The first day of the month asked for, last month by default, or null when it isn't YYYY-MM.
     */
    private function month(): ?CarbonImmutable
    {
        $option = $this->option('month');
        if ($option === null) {
            return CarbonImmutable::now()->startOfMonth()->subMonth();
        }

        if (! is_string($option) || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $option) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m', $option);
    }
}
