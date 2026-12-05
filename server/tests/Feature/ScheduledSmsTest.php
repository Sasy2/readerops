<?php

namespace Tests\Feature;

use App\Enums\ReferralStatus;
use App\Models\Customer;
use App\Models\Referral;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * C-05, C-06, C-08: the daily jobs send one referral reminder after 7 days and one
 * second-pair offer 30 days after a sale, each exactly once, never to an opted-out customer
 * or one whose personal data was deleted (#29).
 */
class ScheduledSmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_reminder_before_the_referral_is_a_week_old(): void
    {
        Referral::factory()->create();
        $this->travel(6)->days();

        $this->artisan('sms:send-referral-reminders')->assertSuccessful();

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_a_referral_still_open_after_a_week_gets_one_reminder(): void
    {
        $referral = Referral::factory()->create();
        $this->travel(8)->days();

        $this->artisan('sms:send-referral-reminders')->expectsOutput('Sent 1 referral reminders.');

        $this->assertDatabaseHas('sms_messages', [
            'template' => 'reminder',
            'recipient_type' => 'customer',
            'recipient_id' => (string) $referral->customer_id,
            'status' => 'sent',
        ]);
        $this->assertNotNull($referral->fresh()->reminder_sent_at);
    }

    public function test_the_reminder_is_never_sent_twice(): void
    {
        Referral::factory()->create();
        $this->travel(8)->days();
        $this->artisan('sms:send-referral-reminders');

        $this->travel(1)->days();
        $this->artisan('sms:send-referral-reminders')->expectsOutput('Sent 0 referral reminders.');

        $this->assertDatabaseCount('sms_messages', 1);
    }

    public function test_a_closed_referral_gets_no_reminder(): void
    {
        $referral = Referral::factory()->create();
        $referral->close(ReferralStatus::Completed, null, null);
        $this->travel(8)->days();

        $this->artisan('sms:send-referral-reminders');

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_no_reminder_for_an_opted_out_or_deleted_customer(): void
    {
        Referral::factory()->create()->customer->optOutOfSms();
        Referral::factory()->create()->customer->deletePersonalData(null);
        $this->travel(8)->days();

        $this->artisan('sms:send-referral-reminders')->expectsOutput('Sent 0 referral reminders.');

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_the_reminder_delay_comes_from_config(): void
    {
        config(['services.sms.referral_reminder_days' => 3]);
        Referral::factory()->create();
        $this->travel(4)->days();

        $this->artisan('sms:send-referral-reminders');

        $this->assertDatabaseCount('sms_messages', 1);
    }

    public function test_no_offer_before_the_sale_is_30_days_old(): void
    {
        Sale::factory()->create();
        $this->travel(29)->days();

        $this->artisan('sms:send-second-pair-offers')->assertSuccessful();

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_a_sale_gets_one_second_pair_offer_after_30_days(): void
    {
        $sale = Sale::factory()->create();
        $this->travel(31)->days();

        $this->artisan('sms:send-second-pair-offers')->expectsOutput('Sent 1 second-pair offers.');

        $this->assertDatabaseHas('sms_messages', [
            'template' => 'second_pair_offer',
            'recipient_id' => (string) $sale->customer_id,
            'status' => 'sent',
        ]);
        $this->assertNotNull($sale->fresh()->second_pair_offer_sent_at);
    }

    public function test_the_offer_is_never_sent_twice(): void
    {
        Sale::factory()->create();
        $this->travel(31)->days();
        $this->artisan('sms:send-second-pair-offers');

        $this->travel(1)->days();
        $this->artisan('sms:send-second-pair-offers')->expectsOutput('Sent 0 second-pair offers.');

        $this->assertDatabaseCount('sms_messages', 1);
    }

    public function test_no_offer_for_an_opted_out_or_deleted_customer(): void
    {
        Customer::find(Sale::factory()->create()->customer_id)->optOutOfSms();
        Customer::find(Sale::factory()->create()->customer_id)->deletePersonalData(null);
        $this->travel(31)->days();

        $this->artisan('sms:send-second-pair-offers')->expectsOutput('Sent 0 second-pair offers.');

        $this->assertDatabaseCount('sms_messages', 0);
    }

    public function test_the_offer_delay_comes_from_config(): void
    {
        config(['services.sms.second_pair_offer_days' => 10]);
        Sale::factory()->create();
        $this->travel(11)->days();

        $this->artisan('sms:send-second-pair-offers');

        $this->assertDatabaseCount('sms_messages', 1);
    }

    public function test_the_jobs_never_log_a_phone_number(): void
    {
        $referral = Referral::factory()->create();
        $sale = Sale::factory()->create();
        $logged = [];
        Event::listen(MessageLogged::class, function (MessageLogged $entry) use (&$logged): void {
            $logged[] = $entry->message.json_encode($entry->context);
        });
        $this->travel(31)->days();

        $this->artisan('sms:send-referral-reminders');
        $this->artisan('sms:send-second-pair-offers');

        $this->assertNotEmpty($logged);
        foreach ([$referral->customer->phone, Customer::find($sale->customer_id)->phone] as $phone) {
            foreach ($logged as $line) {
                $this->assertStringNotContainsString(substr($phone, 4), $line);
            }
        }
    }

    public function test_both_jobs_are_scheduled_daily(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('sms:send-referral-reminders')
            ->expectsOutputToContain('sms:send-second-pair-offers');
    }
}
