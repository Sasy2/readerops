<?php

namespace App\Console\Commands;

use App\Screening\DistributorChecks;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * A-39, A-40, A-42: flags patterns across a distributor's records. Runs hourly
 * (routes/console.php).
 */
#[Signature('integrity:check-distributors')]
#[Description('Flag distributors with too many registrations, a shared phone or many abandoned screenings')]
class CheckDistributors extends Command
{
    public function handle(DistributorChecks $checks): int
    {
        $raised = $checks->run(now());

        // A count only: the flags themselves are for admins (GET /api/admin/flags, #56).
        $this->info("Raised $raised flags.");

        return self::SUCCESS;
    }
}
