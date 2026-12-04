<?php

namespace App\Http\Requests\Admin;

use App\Enums\SmsStatus;
use App\Enums\SmsTemplateKey;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of GET /api/admin/sms-messages. Who may call it is decided by the route group (role:admin).
 */
class ListSmsMessagesRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Only messages with this delivery status. */
            'status' => ['sometimes', Rule::enum(SmsStatus::class)],
            /** Only messages from this template. */
            'template' => ['sometimes', Rule::enum(SmsTemplateKey::class)],
        ];
    }
}
