<?php

namespace App\Console\Commands;

use App\Enums\ReferralStatus;
use App\Models\Referral;
use App\Sms\SmsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * C-05: texts one `reminder` to each customer whose referral is still open
 * services.sms.referral_reminder_days (default 7) after it was raised. Runs daily
 * (routes/console.php). Each referral gets the reminder once: running again sends nothing new.
 */
#[Signature('sms:send-referral-reminders')]
#[Description('Remind customers whose referral is still open after a week (C-05)')]
class SendReferralReminders extends Command
{
    public function handle(SmsService $sms): int
    {
        $cutoff = now()->subDays(config('services.sms.referral_reminder_days'));
        $sent = 0;

        // C-08, #29: opted-out customers and deleted phones are left out here, and SmsService
        // refuses them anyway. chunkById, so stamping reminder_sent_at can't skip a page.
        Referral::where('status', ReferralStatus::Open)
            ->whereNull('reminder_sent_at')
            ->where('created_at', '<=', $cutoff)
            ->whereHas('customer', fn (Builder $customer) => $customer->textable())
            ->with(['customer', 'screening.distributor'])
            ->chunkById(200, function (Collection $referrals) use ($sms, &$sent): void {
                foreach ($referrals as $referral) {
                    if (! $this->claim($referral)) {
                        continue;
                    }
                    $message = $sms->sendReferralReminder(
                        (string) $referral->customer_id,
                        (string) $referral->customer->phone,
                        $referral->screening->distributor->full_name,
                    );
                    $sent += $message === null ? 0 : 1;
                }
            });

        // A count only: never a name or phone in the output or the log (X-14).
        $this->info("Sent $sent referral reminders.");

        return self::SUCCESS;
    }

    /**
     * Stamp the referral before sending, and only if no other run has: a run that overlaps
     * or repeats this one finds it taken. A failed send is not retried, so it never goes twice.
     */
    private function claim(Referral $referral): bool
    {
        return Referral::whereKey($referral->id)
            ->whereNull('reminder_sent_at')
            ->update(['reminder_sent_at' => now()]) === 1;
    }
}
