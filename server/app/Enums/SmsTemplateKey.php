<?php

namespace App\Enums;

/**
 * Every SMS the system sends (A-57). Each template has a fixed set of placeholders the
 * sender fills in, and admins may only use those when they edit the text.
 */
enum SmsTemplateKey: string
{
    case Receipt = 'receipt';
    case Referral = 'referral';
    case Reminder = 'reminder';
    case SecondPairOffer = 'second_pair_offer';
    case Aftercare = 'aftercare';
    case RepaymentReceipt = 'repayment_receipt';

    /**
     * Who receives this message: customers, except the repayment receipt (D-44).
     */
    public function recipientType(): SmsRecipientType
    {
        return $this === self::RepaymentReceipt ? SmsRecipientType::Distributor : SmsRecipientType::Customer;
    }

    /**
     * The placeholders this template may use, written `{name}` in the text.
     *
     * @return list<string>
     */
    public function placeholders(): array
    {
        return match ($this) {
            self::Receipt => ['distributor_name', 'amount', 'date'],
            self::Referral, self::Reminder, self::SecondPairOffer => ['distributor_name'],
            self::Aftercare => [],
            self::RepaymentReceipt => ['amount', 'balance', 'date'],
        };
    }

    /**
     * The text used until an admin edits it. Short, plain words; "near vision screening",
     * never "eye test", and never a diagnosis (S-75).
     */
    public function defaultBody(): string
    {
        return match ($this) {
            self::Receipt => 'Thank you for buying reading glasses from {distributor_name}. You paid GHS {amount} on {date}. Keep this SMS as your receipt.',
            self::Referral => 'After your near vision screening, {distributor_name} asks you to visit an eye care worker for a full check. Please go soon.',
            self::Reminder => 'Reminder from {distributor_name}: please visit the eye care worker for your full check.',
            self::SecondPairOffer => 'Need a second pair of reading glasses, for home or work? Ask {distributor_name}.',
            self::Aftercare => 'Care for your reading glasses: clean them with a soft cloth, keep them in their case, and wear them for close work only.',
            self::RepaymentReceipt => 'ReaderOps: we received your repayment of GHS {amount} on {date}. You still owe GHS {balance}.',
        };
    }
}
