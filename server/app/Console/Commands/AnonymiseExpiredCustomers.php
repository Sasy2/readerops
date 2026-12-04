<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * X-16: deletes the name and phone of customers not screened for the retention period. Runs
 * daily (routes/console.php). Does nothing until CUSTOMER_RETENTION_DAYS is set (Q-29).
 */
#[Signature('customers:anonymise-expired')]
#[Description('Delete the personal data of customers past the retention period (X-16)')]
class AnonymiseExpiredCustomers extends Command
{
    public function handle(): int
    {
        $days = config('privacy.customer_retention_days');
        if ($days === null) {
            $this->info('No retention period set (CUSTOMER_RETENTION_DAYS); nothing deleted.');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($days);
        $count = 0;

        // Last activity is the latest screening, or registration for a customer never screened.
        Customer::whereNull('personal_data_deleted_at')
            ->where('created_at', '<', $cutoff)
            ->whereDoesntHave('screenings', fn ($query) => $query->where('created_at', '>=', $cutoff))
            ->chunkById(200, function ($customers) use (&$count): void {
                foreach ($customers as $customer) {
                    $customer->deletePersonalData(null);
                    $count++;
                }
            });

        // A count only: never a name or phone in the output or the log (X-14).
        $this->info("Deleted the personal data of $count customers.");

        return self::SUCCESS;
    }
}
