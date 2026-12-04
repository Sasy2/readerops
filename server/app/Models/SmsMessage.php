<?php

namespace App\Models;

use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use App\Enums\SmsTemplateKey;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One SMS and its delivery status (A-58). Holds who it went to (type and id) and which
 * template, never the phone number or the text (X-14).
 *
 * @property string $id
 * @property SmsTemplateKey $template
 * @property SmsRecipientType $recipient_type
 * @property string $recipient_id
 * @property SmsStatus $status
 * @property string $driver
 * @property string|null $provider_message_id
 * @property Carbon|null $sent_at
 * @property Carbon $created_at
 */
class SmsMessage extends Model
{
    use HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = ['template', 'recipient_type', 'recipient_id', 'status', 'driver', 'provider_message_id', 'sent_at'];

    /**
     * Unset status means pending, matching the column default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => SmsStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'template' => SmsTemplateKey::class,
            'recipient_type' => SmsRecipientType::class,
            'status' => SmsStatus::class,
            'sent_at' => 'datetime',
        ];
    }
}
