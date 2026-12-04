<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListAuditLogsRequest;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admins search the audit log (A-55). There is deliberately no route to edit or delete
 * an entry (A-56).
 */
class AuditLogController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * Search the audit log.
     *
     * Every create, update and delete of an audited record, newest first, 50 per page.
     * Filter by user, action and date range; dates are whole days, both ends included.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(ListAuditLogsRequest $request): AnonymousResourceCollection
    {
        $logs = AuditLog::filter($request->validated())
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return AuditLogResource::collection($logs);
    }
}
