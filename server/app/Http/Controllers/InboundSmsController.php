<?php

namespace App\Http\Controllers;

use App\Http\Requests\InboundSmsRequest;
use App\Sms\SmsOptOut;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Http\Response;

class InboundSmsController extends Controller
{
    /**
     * Receive an SMS reply.
     *
     * Called by the SMS provider when a customer replies. A reply of `STOP` opts the customer
     * out of every SMS from then on (C-07, C-08); anything else is ignored. Answers `204`
     * whether or not the number is a customer's, so the webhook can't be used to find out
     * who is registered. Needs the shared secret header instead of a sign-in.
     *
     * @unauthenticated
     */
    #[HeaderParameter(InboundSmsRequest::SECRET_HEADER, 'Shared secret set in SMS_INBOUND_SECRET.', required: true, type: 'string')]
    public function __invoke(InboundSmsRequest $request, SmsOptOut $optOut): Response
    {
        $optOut->handleReply($request->string('from')->value(), $request->string('text')->value());

        return response()->noContent();
    }
}
