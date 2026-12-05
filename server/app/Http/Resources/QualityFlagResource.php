<?php

namespace App\Http\Resources;

use App\Models\QualityFlag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Something about a screening or a distributor for an admin to look at (A-44).
 *
 * @mixin QualityFlag
 */
class QualityFlagResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** e.g. `too_fast` or `shared_device`; `docs/architecture.md` > Integrity flags lists them. */
            'type' => $this->type,
            /** What was seen, e.g. `{"duration_ms": 15000, "min_screening_ms": 20000}`. Never a name or phone. */
            'detail' => $this->detail,
            'distributor' => $this->whenLoaded('distributor', fn (): array => [
                'id' => $this->distributor->id,
                'full_name' => $this->distributor->full_name,
            ]),
            /** `null` for a flag about the distributor's pattern rather than one screening (A-39, A-40, A-42). */
            'screening_id' => $this->screening_id,
            /** When it was raised. */
            'created_at' => $this->created_at,
        ];
    }
}
