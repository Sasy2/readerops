<?php

namespace App\Http\Controllers\Distributor;

use App\Auth\GhanaPhone;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\FindCustomerRequest;
use App\Http\Requests\Distributor\RegisterCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\CustomerScreeningResource;
use App\Models\Customer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A distributor finds a returning customer by phone (D-06, D-40), registers a new one with
 * their consent (D-08, D-09, X-15), and reads the history of their own customers (D-07).
 * The phone number is never returned or logged (X-14).
 */
class CustomerController extends Controller
{
    /**
     * Find a customer by phone.
     *
     * Any written form of the same number finds the same customer. Any distributor can serve a
     * returning customer (D-40), so a customer registered by another distributor is found too,
     * but only their `id` is returned: their details stay with the distributor who registered
     * them (X-01).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws NotFoundHttpException 404: no customer has this phone; register them
     * @throws ValidationException 422: not a Ghana phone number
     */
    public function lookup(FindCustomerRequest $request): CustomerResource
    {
        $customer = Customer::withPhone($request->validated('phone'))->first()
            ?? throw new NotFoundHttpException;

        return new CustomerResource($customer);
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
            throw new ConflictHttpException;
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
            throw new ConflictHttpException;
        }

        // X-14: ids only, never the person's details.
        Log::info('Customer registered', ['customer_id' => $customer->id, 'distributor_id' => $customer->distributor_id]);

        return (new CustomerResource($customer))->response()->setStatusCode(201);
    }

    /**
     * A customer's history.
     *
     * The screenings of a customer the signed-in distributor registered, newest first,
     * including those another distributor did (D-40). Purchases and referrals join this once
     * those records exist.
     *
     * @return array{data: array{screenings: AnonymousResourceCollection<CustomerScreeningResource>}}
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor, or another distributor's customer
     */
    public function history(Customer $customer): array
    {
        Gate::authorize('view', $customer);

        $screenings = $customer->screenings()->latest('started_at')->orderByDesc('created_at')->get();

        return ['data' => ['screenings' => CustomerScreeningResource::collection($screenings)]];
    }
}
