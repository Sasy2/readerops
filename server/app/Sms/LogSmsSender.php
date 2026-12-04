<?php

namespace App\Sms;

use App\Models\SmsMessage;
use Illuminate\Support\Facades\Log;

/**
 * SMS_DRIVER=log: SMS is stubbed for the course build, so each message is written to the log
 * instead of being sent.
 */
class LogSmsSender implements SmsSender
{
    /**
     * Log that the message would have been sent. Always succeeds.
     */
    public function send(SmsMessage $message, string $phone, string $text): ?string
    {
        // X-07, X-14: logs never hold the phone number, and the text is left out too because
        // it can hold a name and an amount. The id leads to the sms_messages row.
        Log::info('SMS sent (log driver)', [
            'sms_message_id' => $message->id,
            'template' => $message->template->value,
            'recipient_type' => $message->recipient_type->value,
            'recipient_id' => $message->recipient_id,
            'characters' => mb_strlen($text),
        ]);

        return null;
    }
}
