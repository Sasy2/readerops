<?php

namespace App\Http\Resources;

use App\Sync\SyncResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What happened to one synced record (D-39).
 *
 * @mixin SyncResult
 */
class SyncResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            /** The `key` the phone sent with the record. */
            'key' => $this->key,
            'type' => $this->type,
            /** `accepted`: stored now. `duplicate`: already stored, nothing new. `rejected`: not stored, see `error`. */
            'status' => $this->status,
            /**
             * The stored record, as its own endpoint returns it (CustomerResource,
             * ScreeningResource, SaleResource or WalkAwayResource); `null` when rejected.
             */
            'record' => $this->record,
            /**
             * Why it was rejected, in the API's error shape (`docs/api.md` > Errors), e.g.
             * `validation_failed` with field errors in `details`; `null` otherwise.
             */
            'error' => $this->error,
        ];
    }
}
