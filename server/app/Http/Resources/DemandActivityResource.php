<?php

namespace App\Http\Resources;

use App\Models\DemandActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An outreach activity (A-37).
 *
 * @mixin DemandActivity
 */
class DemandActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** `YYYY-MM-DD` */
            'held_on' => $this->held_on->toDateString(),
            /** `null` when it wasn't in a programme region. */
            'region' => $this->region === null ? null : [
                'id' => $this->region->id,
                'name' => $this->region->name,
            ],
            'area' => $this->area,
            /** An estimate. */
            'people_reached' => $this->people_reached,
            'description' => $this->description,
            /** The admin who logged it. */
            'recorded_by' => $this->recorded_by,
            'created_at' => $this->created_at,
        ];
    }
}
