<?php

namespace App\Sms;

use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use App\Enums\SmsTemplateKey;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\SmsMessage;
use App\Models\SmsTemplate;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The one place that sends SMS (A-57, A-58). Fills the template, records the message and its
 * delivery status, and hands it to the configured SmsSender.
 *
 * Call it after the sale, referral or repayment is committed: a failed SMS is recorded as
 * `failed` and never throws, so it cannot undo the record that triggered it.
 *
 * C-08: a customer who replied STOP, or whose personal data was deleted (#29), is never
 * texted. send() checks it itself, so no caller can skip the check: it returns null instead.
 */
class SmsService
{
    /**
     * Shown in messages, e.g. "4 Dec 2026".
     */
    private const DATE_FORMAT = 'j M Y';

    public function __construct(private SmsSender $sender) {}

    /**
     * C-03, S-91: after a sale the customer gets a receipt, then the aftercare tips.
     *
     * @param  string  $amount  price paid in cedis, formatted for display (e.g. "25.00")
     * @return array{0: SmsMessage|null, 1: SmsMessage|null} the receipt and the aftercare message;
     *                                                       null when the customer can't be texted (C-08)
     */
    public function sendSaleMessages(string $customerId, string $phone, string $distributorName, string $amount, CarbonInterface $soldAt): array
    {
        return [
            $this->send(SmsTemplateKey::Receipt, $customerId, $phone, [
                'distributor_name' => $distributorName,
                'amount' => $amount,
                'date' => $soldAt->format(self::DATE_FORMAT),
            ]),
            $this->send(SmsTemplateKey::Aftercare, $customerId, $phone, []),
        ];
    }

    /**
     * C-04: a referred customer is told to visit an eye care worker.
     *
     * @return SmsMessage|null null when the customer can't be texted (C-08)
     */
    public function sendReferral(string $customerId, string $phone, string $distributorName): ?SmsMessage
    {
        return $this->send(SmsTemplateKey::Referral, $customerId, $phone, ['distributor_name' => $distributorName]);
    }

    /**
     * C-05: a referral still open after a week reminds the customer to go for the full check.
     *
     * @return SmsMessage|null null when the customer can't be texted (C-08)
     */
    public function sendReferralReminder(string $customerId, string $phone, string $distributorName): ?SmsMessage
    {
        return $this->send(SmsTemplateKey::Reminder, $customerId, $phone, ['distributor_name' => $distributorName]);
    }

    /**
     * C-06: some weeks after a sale the customer is offered a second pair.
     *
     * @return SmsMessage|null null when the customer can't be texted (C-08)
     */
    public function sendSecondPairOffer(string $customerId, string $phone, string $distributorName): ?SmsMessage
    {
        return $this->send(SmsTemplateKey::SecondPairOffer, $customerId, $phone, ['distributor_name' => $distributorName]);
    }

    /**
     * D-44: a distributor gets a receipt for each stock credit repayment.
     *
     * @param  string  $amount  repaid, in cedis, formatted for display
     * @param  string  $balance  still owed after this repayment, in cedis, formatted for display
     * @return SmsMessage|null null when the distributor has no phone number on their profile
     */
    public function sendRepaymentReceipt(Profile $distributor, string $amount, string $balance, CarbonInterface $paidAt): ?SmsMessage
    {
        if ($distributor->phone === null) {
            return null;
        }

        return $this->send(SmsTemplateKey::RepaymentReceipt, $distributor->id, $distributor->phone, [
            'amount' => $amount,
            'balance' => $balance,
            'date' => $paidAt->format(self::DATE_FORMAT),
        ]);
    }

    /**
     * Send one templated SMS and record its delivery status.
     *
     * @param  string  $recipientId  customer id or distributor profile id, matching the template's recipient type
     * @param  array<string, string>  $values  a value for each of the template's placeholders
     * @return SmsMessage|null null, with nothing recorded or sent, when a customer can't be texted (C-08)
     */
    public function send(SmsTemplateKey $template, string $recipientId, string $phone, array $values): ?SmsMessage
    {
        if ($template->recipientType() === SmsRecipientType::Customer && ! $this->mayTextCustomer($recipientId, $phone)) {
            // X-07, X-14: ids only. The reason is left out too: it would say the customer opted out.
            Log::info('SMS not sent: customer cannot be texted', ['template' => $template->value, 'customer_id' => $recipientId]);

            return null;
        }

        $text = TemplateText::render(SmsTemplate::forKey($template)->body, $values);

        $message = SmsMessage::create([
            'template' => $template,
            'recipient_type' => $template->recipientType(),
            'recipient_id' => $recipientId,
            'driver' => config('services.sms.driver'),
        ]);

        try {
            $providerMessageId = $this->sender->send($message, $phone, $text);
        } catch (Throwable $failure) {
            // A-58: the failure is kept as the message's status for admins to see. The exception
            // message is left out of the log as a provider error may quote the phone number.
            Log::warning('SMS failed', ['sms_message_id' => $message->id, 'exception' => $failure::class]);
            $message->update(['status' => SmsStatus::Failed]);

            return $message;
        }

        $message->update([
            'status' => SmsStatus::Sent,
            'provider_message_id' => $providerMessageId,
            'sent_at' => now(),
        ]);

        return $message;
    }

    /**
     * C-08, #29: the customer exists, has not replied STOP, still has a phone, and the number
     * is their own, so a caller can't reach an opted-out number by pairing it with another id.
     */
    private function mayTextCustomer(string $customerId, string $phone): bool
    {
        return Customer::find($customerId)?->canReceiveSmsAt($phone) ?? false;
    }
}
