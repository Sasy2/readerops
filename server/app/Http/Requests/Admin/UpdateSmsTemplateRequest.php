<?php

namespace App\Http\Requests\Admin;

use App\Enums\SmsTemplateKey;
use App\Models\SmsTemplate;
use App\Sms\TemplateText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Body of PUT /api/admin/sms-templates/{template}. Who may call it is decided by the route
 * group (role:admin).
 */
class UpdateSmsTemplateRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            /** The new text. Use only this template's placeholders, written `{name}`. */
            'body' => ['required', 'string', 'max:'.SmsTemplate::MAX_LENGTH],
        ];
    }

    /**
     * A placeholder the sender doesn't fill would reach the customer as `{name}`, so it is
     * refused here.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('body')) {
                return;
            }

            /** @var SmsTemplateKey $template */
            $template = $this->route('template');
            $unknown = array_diff(TemplateText::placeholders($this->string('body')->value()), $template->placeholders());

            if ($unknown !== []) {
                $allowed = $template->placeholders() === []
                    ? 'This template has no placeholders.'
                    : 'Use only: {'.implode('}, {', $template->placeholders()).'}.';
                $validator->errors()->add('body', 'Unknown placeholder {'.implode('}, {', $unknown).'}. '.$allowed);
            }
        }];
    }
}
