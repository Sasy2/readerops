<?php

namespace App\Http\Resources;

use App\Models\CommissionLine;
use App\Models\CommissionStatement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A-48, D-33: what a distributor earned in one month, from verified commission only.
 *
 * @mixin CommissionStatement
 */
class CommissionStatementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** `YYYY-MM`: commission the server verified in this month (Ghana time). */
            'month' => $this->month,
            /** How many commission lines it adds up. */
            'line_count' => $this->line_count,
            /** Whole pesewas (GHS 1 = 100). Never changes once generated. */
            'total_pesewas' => $this->total_pesewas,
            /** When the statement was generated. */
            'created_at' => $this->created_at,
            /** The sales it pays for, oldest verified first. Only on `GET /statements/{id}`. */
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn (CommissionLine $line): array => [
                'id' => $line->id,
                'sale_id' => $line->sale_id,
                /** `sale` (first pair) or `second_pair`. */
                'kind' => $line->kind,
                'amount_pesewas' => $line->amount_pesewas,
                /** When the phone recorded the sale. */
                'sold_at' => $line->sale->sold_at,
                /** When the server verified the commission: this decides the statement's month. */
                'verified_at' => $line->verified_at,
            ])),
        ];
    }
}
