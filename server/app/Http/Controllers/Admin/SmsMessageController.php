<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListSmsMessagesRequest;
use App\Http\Resources\SmsMessageResource;
use App\Models\SmsMessage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admins see the delivery status of every SMS (A-58).
 */
class SmsMessageController extends Controller
{
    /**
     * List sent SMS.
     *
     * Newest first, 50 per page. Shows who each SMS went to (type and id) and its status,
     * never the phone number or the text.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(ListSmsMessagesRequest $request): AnonymousResourceCollection
    {
        $messages = SmsMessage::query()
            ->when($request->validated('status'), fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($request->validated('template'), fn (Builder $query, string $template): Builder => $query->where('template', $template))
            ->latest()
            ->paginate(50);

        return SmsMessageResource::collection($messages);
    }
}
