<?php

namespace App\Sync;

use App\Enums\SyncRecordType;
use App\Enums\SyncStatus;

/**
 * The outcome of one synced record (D-39).
 */
final readonly class SyncResult
{
    /**
     * @param  string  $key  the key the phone gave the record, to match the answer to its queue
     * @param  array<string, mixed>|null  $record  the stored record, as its own endpoint returns it in `data`; null when rejected
     * @param  array{code: string, message: string, details: array<string, list<string>>|null}|null  $error  why it was rejected, in the API's error shape
     */
    public function __construct(
        public string $key,
        public SyncRecordType $type,
        public SyncStatus $status,
        public ?array $record = null,
        public ?array $error = null,
    ) {}
}
