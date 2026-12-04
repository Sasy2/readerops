<?php

namespace App\Http\Controllers\Distributor;

use App\Auth\GhanaPhone;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\FindCustomerRequest;
use App\Http\Requests\Distributor\ListCustomersRequest;
use App\Http\Requests\Distributor\RegisterCustomerRequest;
use App\Http\Resources\CustomerReferralResource;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\CustomerScreeningResource;
use App\Models\Customer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * A distributor lists and searches their own customers (D-06), finds a returning customer by
 * phone (D-06, D-40), registers a new one with their consent (D-08, D-09, X-15), and reads the
 * history of their own customers (D-07).
 * The phone number is never returned or logged (X-14).
 */
class CustomerController extends Controller
{
    private const ALREADY_REGISTERED = 'This phone is already registered. Find the customer instead.';

    private const PER_PAGE = 50;

    /**
     * My customers.
     *
     * The customers the signed-in distributor registered, newest first, 50 per page, each with
     * when they were last screened. `search` matches part of the name, ignoring case. To find
     * someone by phone use the lookup instead: a phone never goes in a URL (X-14), and the
     * lookup also finds customers another distributor registered (D-40), who are not listed
     * here (X-01).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws ValidationException 422: `search` is over 120 characters
     */
    public function index(ListCustomersRequest $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->validated('search'));

        // X-01: a list is filtered in the query; the policy only checks one record.
        $customers = Customer::where('distributor_id', $request->user()->id)
            ->when($search !== '', function (Builder $query) use ($search): void {
                // Escape LIKE's wildcards so a typed % or _ matches itself; bound, never concatenated.
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search));
                $query->whereRaw("lower(name) like ? escape '!'", ["%{$escaped}%"]);
            })
            ->withMax('screenings', 'started_at')
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return CustomerResource::collection($customers);
    }

    /**
     * Find a customer by phone.
     *
     * Any written form of the same number finds the same customer. Any distributor can serve a
     * returning customer (D-40), so a customer registered by another distributor is found too,
     * with what screening needs (date of birth, sex, language) but not their name (X-01).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws ModelNotFoundException 404: no customer has this phone; register them
     * @throws ValidationException 422: not a Ghana phone number
     */
    public function lookup(FindCustomerRequest $request): CustomerResource
    {
        return new CustomerResource(Customer::withPhone($request->validated('phone'))->firstOrFail());
    }

    /**
     * Register a customer.
     *
     * Saves a new customer for the signed-in distributor, with their consent recorded now
     * (D-09, X-15). Without `consent: true` nothing is saved. Find the phone first: a phone
     * that is already registered, by any distributor, gets a 409.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws ConflictHttpException 409: a customer with this phone is already registered
     * @throws ValidationException 422: no consent, or a field is missing or not valid
     */
    public function store(RegisterCustomerRequest $request): JsonResponse
    {
        if (Customer::withPhone($request->validated('phone'))->exists()) {
            throw new ConflictHttpException(self::ALREADY_REGISTERED);
        }

        try {
            // X-15: the consent time and distributor come from the server, never the body.
            $customer = Customer::create([
                ...$request->safe()->except('consent'),
                // Stored as +233XXXXXXXXX, however it was typed.
                'phone' => GhanaPhone::normalize($request->validated('phone')),
                'consented_at' => now(),
                'distributor_id' => $request->user()->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two registrations of the same phone at once: the second loses on phone_hash.
            throw new ConflictHttpException(self::ALREADY_REGISTERED);
        }

        // X-14: ids only, never the person's details.
        Log::info('Customer registered', ['customer_id' => $customer->id, 'distributor_id' => $customer->distributor_id]);

        return (new CustomerResource($customer))->response()->setStatusCode(201);
    }

    /**
     * One of my customers.
     *
     * A customer the signed-in distributor registered, by id, e.g. to reopen a screening after
     * the page reloads. Only your own: an id alone never reveals another distributor's customer
     * (X-01); serve those through the phone lookup (D-40).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor, or another distributor's customer
     * @throws ModelNotFoundException 404: no customer with this id
     */
    public function show(Customer $customer): CustomerResource
    {
        Gate::authorize('view', $customer);

        return new CustomerResource($customer->loadMax('screenings', 'started_at'));
    }

    /**
     * A customer's history.
     *
     * The screenings and referrals of a customer the signed-in distributor registered, newest
     * first, including those another distributor did (D-40). Purchases join this once sales
     * exist (#44).
     *
     * @return array{data: array{screenings: AnonymousResourceCollection<CustomerScreeningResource>, referrals: AnonymousResourceCollection<CustomerReferralResource>}}
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor, or another distributor's customer
     */
    public function history(Customer $customer): array
    {
        Gate::authorize('view', $customer);

        $screenings = $customer->screenings()->latest('started_at')->orderByDesc('created_at')->get();
        $referrals = $customer->referrals()->latest()->orderByDesc('id')->get();

        return ['data' => [
            'screenings' => CustomerScreeningResource::collection($screenings),
            'referrals' => CustomerReferralResource::collection($referrals),
        ]];
    }
}
