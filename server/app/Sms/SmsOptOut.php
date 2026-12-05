<?php

namespace App\Sms;

use App\Models\Customer;
use Illuminate\Support\Facades\Log;

/**
 * C-07: reads a customer's SMS reply and opts them out when it says STOP.
 */
class SmsOptOut
{
    /**
     * The reply that opts out, matched whole, ignoring case and surrounding spaces.
     */
    private const STOP_KEYWORD = 'STOP';

    /**
     * Opt out the customer with this number if the reply is STOP. Any other reply, or a number
     * that isn't a customer's, is ignored.
     *
     * @param  string  $phone  the number the reply came from, in any common Ghana form
     * @param  string  $text  the reply; never logged or stored (X-14)
     */
    public function handleReply(string $phone, string $text): void
    {
        if (! $this->isStop($text)) {
            return;
        }

        $customer = Customer::withPhone($phone)->first();
        if ($customer === null) {
            return;
        }

        $customer->optOutOfSms();

        // X-07, X-14: the id only, never the number or the text.
        Log::info('Customer opted out of SMS', ['customer_id' => $customer->id]);
    }

    private function isStop(string $text): bool
    {
        return strcasecmp(trim($text), self::STOP_KEYWORD) === 0;
    }
}
