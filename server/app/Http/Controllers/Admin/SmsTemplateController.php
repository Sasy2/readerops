<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SmsTemplateKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSmsTemplateRequest;
use App\Http\Resources\SmsTemplateResource;
use App\Models\SmsTemplate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Admins read and edit the SMS texts (A-57).
 */
class SmsTemplateController extends Controller
{
    /**
     * List the SMS templates.
     *
     * Every template, with the text in use: the admin's edit, or the default text.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(): AnonymousResourceCollection
    {
        $edited = SmsTemplate::all()->keyBy(fn (SmsTemplate $template): string => $template->key->value);

        $templates = array_map(
            fn (SmsTemplateKey $key): SmsTemplate => $edited[$key->value] ?? SmsTemplate::forKey($key),
            SmsTemplateKey::cases(),
        );

        return SmsTemplateResource::collection($templates);
    }

    /**
     * Edit an SMS template.
     *
     * The new text is used for every SMS sent from now on. It may only use the template's own
     * placeholders.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws NotFoundHttpException 404: no template with this key
     */
    public function update(UpdateSmsTemplateRequest $request, SmsTemplateKey $template): JsonResponse
    {
        $smsTemplate = SmsTemplate::forKey($template);
        $smsTemplate->body = $request->validated('body');
        // TODO(#18): audit this edit with the Auditable trait once #18 is merged (X-07, A-55).
        $smsTemplate->save();

        // 200 even for the first edit, which creates the row: to the admin it is an edit.
        return (new SmsTemplateResource($smsTemplate))->response()->setStatusCode(200);
    }
}
