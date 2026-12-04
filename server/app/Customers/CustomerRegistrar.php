<?php

namespace App\Customers;

use App\Auth\GhanaPhone;
use App\Models\Customer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;

/**
 * Registers a customer with their consent (D-08, D-09, X-15), once per phone number. Used by
 * POST /api/distributor/customers and by sync (#36).
 */
class CustomerRegistrar
{
    /**
     * Registers the customer, or returns the one already registered with this phone, by any
     * distributor. `created` is false when the phone was already registered.
     *
     * @param  array{phone: string, name: string, date_of_birth: string, sex: string, language: string, consent: bool}  $validated  the validated RegisterCustomerRequest body
     * @param  string  $distributorId  the signed-in distributor, never taken from the body
     * @return array{customer: Customer, created: bool}
     */
    public function register(array $validated, string $distributorId): array
    {
        $existing = Customer::withPhone($validated['phone'])->first();
        if ($existing !== null) {
            return ['customer' => $existing, 'created' => false];
        }

        try {
            unset($validated['consent']);
            // X-15: the consent time and distributor come from the server, never the body.
            $customer = Customer::create([
                ...$validated,
                // Stored as +233XXXXXXXXX, however it was typed.
                'phone' => GhanaPhone::normalize($validated['phone']),
                'consented_at' => now(),
                'distributor_id' => $distributorId,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two registrations of the same phone at once: the second loses on phone_hash.
            return ['customer' => Customer::withPhone($validated['phone'])->firstOrFail(), 'created' => false];
        }

        // X-14: ids only, never the person's details.
        Log::info('Customer registered', ['customer_id' => $customer->id, 'distributor_id' => $customer->distributor_id]);

        return ['customer' => $customer, 'created' => true];
    }
}
