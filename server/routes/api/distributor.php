<?php

/*
 * Distributor endpoints: served under /api/distributor and named distributor.*. Every
 * route here is only reachable by a signed-in, active distributor: routes/api.php wraps
 * this file in auth.supabase + role:distributor. A route that loads a record must still
 * authorize it (a policy extending App\Policies\DistributorOwnedPolicy), so a distributor
 * only ever sees their own data.
 *
 * Example: Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
 */
