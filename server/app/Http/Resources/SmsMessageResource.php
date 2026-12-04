<?php

namespace App\Http\Resources;

use App\Models\SmsMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One SMS and its delivery status (A-58). Never the phone number or the text (X-14).
 *
 * @mixin SmsMessage
 */
class SmsMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'template' => $this->template,
            'recipient_type' => $this->recipient_type,
            /** The customer id, or the distributor's profile id. */
            'recipient_id' => $this->recipient_id,
            'status' => $this->status,
            /** The SMS_DRIVER that handled it, e.g. `log`. */
            'driver' => $this->driver,
            /** When the driver accepted it; null unless `sent`. */
            'sent_at' => $this->sent_at,
            'created_at' => $this->created_at,
        ];
    }
}
