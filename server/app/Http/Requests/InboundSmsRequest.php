<?php

namespace App\Http\Requests;

use App\Rules\GhanaPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Body of POST /api/sms/inbound: an SMS a customer sent us (C-07). Called by the SMS
 * provider, not by a signed-in user, so the shared secret header is the only proof of who
 * is calling.
 */
class InboundSmsRequest extends FormRequest
{
    /**
     * The header that carries the shared secret (config services.sms.inbound_secret).
     */
    public const SECRET_HEADER = 'X-Sms-Webhook-Secret';

    /**
     * Checked before the body is validated, so a caller without the secret learns nothing
     * from validation errors. Refuses everything while no secret is set.
     */
    public function authorize(): bool
    {
        $secret = (string) config('services.sms.inbound_secret');

        // Constant-time compare, so the secret can't be guessed from response times.
        return $secret !== '' && hash_equals($secret, (string) $this->header(self::SECRET_HEADER));
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** The number the SMS came from, in any common Ghana form. */
            'from' => ['required', 'string', new GhanaPhoneNumber],
            /** The text of the SMS. `STOP` opts the customer out; anything else is ignored. */
            'text' => ['required', 'string', 'max:1600'],
        ];
    }
}
