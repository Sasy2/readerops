<?php

namespace App\Http\Resources;

use App\Models\SmsTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An SMS template as admins edit it (A-57).
 *
 * @mixin SmsTemplate
 */
class SmsTemplateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            /** Who receives it: `customer`, or `distributor` for the repayment receipt. */
            'recipient' => $this->key->recipientType(),
            'body' => $this->body,
            /**
             * The placeholders the text may use, without braces.
             *
             * @var list<string>
             */
            'placeholders' => $this->key->placeholders(),
            /**
             * False while the default text is in use.
             *
             * @var bool
             */
            'edited' => $this->exists,
            /** When an admin last edited it; null while the default text is in use. */
            'updated_at' => $this->updated_at,
        ];
    }
}
