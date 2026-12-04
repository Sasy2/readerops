<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\SyncRequest;
use App\Http\Resources\SyncResultResource;
use App\Sync\SyncProcessor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * The offline queue's way in (D-37, D-39, X-03, X-06).
 */
class SyncController extends Controller
{
    /**
     * Sync queued records.
     *
     * Sends the customers, screenings, sales and walk-aways the phone recorded offline in one
     * call, in the order they were made. Each record is checked and stored exactly as its own endpoint would,
     * and gets its own result, in the same order: `accepted`, `duplicate` (already stored, e.g.
     * by an earlier sync that lost its answer) or `rejected` with the reason. One rejection never
     * stops the others, so the call itself succeeds with `200` whatever happened to the records.
     * Keep a rejected record to show the distributor; resend only what failed for a passing
     * reason, e.g. no network or stock not yet confirmed.
     *
     * A screening of a customer registered offline names them with `customer_key`, the `key`
     * of that customer's record in the same sync.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws ValidationException 422: the envelope is invalid, e.g. no records, more than 50, or a repeated key
     */
    public function store(SyncRequest $request, SyncProcessor $processor): AnonymousResourceCollection
    {
        /** @var list<array{type: string, key: string, data: array<string, mixed>}> $records */
        $records = $request->validated('records');

        return SyncResultResource::collection($processor->process($records, $request));
    }
}
