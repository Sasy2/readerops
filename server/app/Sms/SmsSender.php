<?php

namespace App\Sms;

use App\Models\SmsMessage;
use Throwable;

/**
 * Hands one SMS to a provider. The driver is picked by SMS_DRIVER (config services.sms.driver,
 * bound in AppServiceProvider): `log` for the course build. A real provider is a new class
 * implementing this, and SmsService does not change.
 */
interface SmsSender
{
    /**
     * Send the text to the phone number.
     *
     * Implementations must never log or store the phone number or the text (X-07, X-14):
     * use the message's id, template and recipient id instead.
     *
     * @param  SmsMessage  $message  the delivery record, for ids only
     * @return string|null the provider's id for the message, if it gives one
     *
     * @throws Throwable when the provider refuses or cannot be reached
     */
    public function send(SmsMessage $message, string $phone, string $text): ?string;
}
