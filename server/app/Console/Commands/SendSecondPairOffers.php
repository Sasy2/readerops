<?php

namespace App\Console\Commands;

use App\Models\Sale;
use App\Sms\SmsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * C-06: texts one `second_pair_offer` to the customer services.sms.second_pair_offer_days
 * (default 30) after each sale. Runs daily (routes/console.php). Each sale gets the offer
 * once: running again sends nothing new.
 */
#[Signature('sms:send-second-pair-offers')]
#[Description('Offer a second pair a month after a sale (C-06)')]
class SendSecondPairOffers extends Command
{
    public function handle(SmsService $sms): int
    {
        $cutoff = now()->subDays(config('services.sms.second_pair_offer_days'));
        $sent = 0;

        // C-08, #29: opted-out customers and deleted phones are left out here, and SmsService
        // refuses them anyway. chunkById, so stamping second_pair_offer_sent_at can't skip a page.
        Sale::whereNull('second_pair_offer_sent_at')
            ->where('sold_at', '<=', $cutoff)
            ->whereHas('customer', fn (Builder $customer) => $customer->textable())
            ->with(['customer', 'distributor'])
            ->chunkById(200, function (Collection $sales) use ($sms, &$sent): void {
                foreach ($sales as $sale) {
                    if (! $this->claim($sale)) {
                        continue;
                    }
                    $message = $sms->sendSecondPairOffer(
                        (string) $sale->customer_id,
                        (string) $sale->customer->phone,
                        $sale->distributor->full_name,
                    );
                    $sent += $message === null ? 0 : 1;
                }
            });

        // A count only: never a name or phone in the output or the log (X-14).
        $this->info("Sent $sent second-pair offers.");

        return self::SUCCESS;
    }

    /**
     * Stamp the sale before sending, and only if no other run has: a run that overlaps or
     * repeats this one finds it taken. A failed send is not retried, so it never goes twice.
     */
    private function claim(Sale $sale): bool
    {
        return Sale::whereKey($sale->id)
            ->whereNull('second_pair_offer_sent_at')
            ->update(['second_pair_offer_sent_at' => now()]) === 1;
    }
}
