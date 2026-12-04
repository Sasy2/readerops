<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Admins act on a customer's records (C-09).
 */
class CustomerController extends Controller
{
    /**
     * Delete a customer's personal data.
     *
     * On the customer's request (C-09): removes their name and phone number for good. Their
     * screenings, sales and referrals stay, without anything that identifies them, so
     * statistics still count them. Calling it again does nothing and still returns `204`.
     *
     * @status 204
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no customer with this id
     */
    public function deletePersonalData(Request $request, Customer $customer): Response
    {
        $customer->deletePersonalData($request->user()?->getAuthIdentifier());

        return response()->noContent();
    }
}
