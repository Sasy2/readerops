<?php

namespace App\Http\Resources;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * D-06, D-40: a customer as a distributor sees them. Never the phone or its hash (X-14).
 *
 * X-01: the personal details are only included for a distributor allowed to view the
 * customer (the one who registered them). Any other distributor gets the id alone, enough
 * to serve a returning customer (D-40).
 *
 * @mixin Customer
 */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canView = Gate::allows('view', $this->resource);

        return [
            'id' => $this->id,
            /** True when the signed-in distributor registered this customer; only then are the details below included. */
            'registered_by_me' => $this->distributor_id === $request->user()->id,
            'name' => $this->when($canView, fn () => $this->name),
            /** `YYYY-MM-DD`. */
            'date_of_birth' => $this->when($canView, fn () => $this->date_of_birth->toDateString()),
            /** `female` or `male`. */
            'sex' => $this->when($canView, fn () => $this->sex),
            'language' => $this->when($canView, fn () => $this->language),
            /** X-15: when the registering distributor recorded consent. */
            'consented_at' => $this->when($canView, fn () => $this->consented_at),
        ];
    }
}
