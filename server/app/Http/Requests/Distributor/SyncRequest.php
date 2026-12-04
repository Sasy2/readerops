<?php

namespace App\Http\Requests\Distributor;

use App\Enums\SyncRecordType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Body of POST /api/distributor/sync: the records the phone queued offline (D-37), in the order
 * they were made. Only the envelope is checked here; each record's `data` is checked by its own
 * endpoint's rules, and a record that fails is rejected on its own (D-39).
 */
class SyncRequest extends FormRequest
{
    /**
     * The most records one sync takes; the phone sends a longer queue in several calls.
     */
    public const MAX_RECORDS = 50;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Customers first, then their screenings, then sales: records are stored in this order. */
            'records' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_RECORDS],
            'records.*' => ['required', 'array:type,key,data'],
            'records.*.type' => ['required', 'string', Rule::enum(SyncRecordType::class)],
            /** The phone's own id for the queued record, returned with its result. Unique in a sync. */
            'records.*.key' => ['required', 'uuid', 'distinct'],
            /**
             * The body the record's own endpoint takes: POST /api/distributor/customers,
             * /screenings, /sales or /walk-aways. A screening may send `customer_key` (a
             * customer record's `key` earlier in this sync) instead of `customer_id`.
             *
             * @var array<string, mixed>
             */
            'records.*.data' => ['required', 'array'],
        ];
    }
}
