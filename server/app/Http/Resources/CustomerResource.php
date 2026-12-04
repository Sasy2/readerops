<?php

namespace App\Http\Resources;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * D-06, D-40: a customer as a distributor sees them. Never the phone or its hash (X-14).
 *
 * D-40, X-01: any distributor may serve a returning customer, so they get what screening
 * needs: date of birth (the age gates and the starting power, S-21, S-77), sex and language.
 * The name and the consent record stay with the distributor who registered them.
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
            /** True when the signed-in distributor registered this customer; only then are `name` and `consented_at` included. */
            'registered_by_me' => $this->distributor_id === $request->user()->id,
            /** Only for the distributor who registered them; `null` after a data deletion (#29). */
            'name' => $this->when($canView, fn () => $this->name),
            /** `YYYY-MM-DD`. */
            'date_of_birth' => $this->date_of_birth->toDateString(),
            /** `female` or `male`. */
            'sex' => $this->sex,
            /** The language the customer chose, e.g. `tw`. */
            'language' => $this->language,
            /** X-15: when the registering distributor recorded consent. */
            'consented_at' => $this->when($canView, fn () => $this->consented_at),
            /** In the list of my customers only: when they were last screened, `null` if never. */
            'last_screened_at' => $this->whenAggregated('screenings', 'started_at', 'max', fn ($startedAt) => $startedAt === null ? null : Carbon::parse($startedAt)),
        ];
    }
}
