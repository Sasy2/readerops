<?php

namespace App\Http\Resources;

use App\Models\DemandActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A logged outreach activity (A-37).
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
            /** `YYYY-MM-DD`. */
            'activity_date' => $this->activity_date->toDateString(),
            'area' => $this->area,
            /** Estimated, as entered by the admin. */
            'people_reached' => $this->people_reached,
            /** Profile id of the admin who logged it. */
            'logged_by' => $this->logged_by,
        ];
    }
}
