<?php

use App\Http\Controllers\Distributor\CustomerController;
use App\Http\Controllers\Distributor\ScreeningController;
use App\Http\Controllers\Distributor\StockRequestController;
use Illuminate\Support\Facades\Route;

/*
 * Distributor endpoints: served under /api/distributor and named distributor.*. Every
 * route here is only reachable by a signed-in, active distributor: routes/api.php wraps
 * this file in auth.supabase + role:distributor. A route that loads a record must still
 * authorize it (a policy extending App\Policies\DistributorOwnedPolicy), so a distributor
 * only ever sees their own data.
 */

// D-24: ask Eyecon for more stock of a lens power, and see your own requests.
Route::get('/stock-requests', [StockRequestController::class, 'index'])->name('stock-requests.index');
Route::post('/stock-requests', [StockRequestController::class, 'store'])->name('stock-requests.store');
Route::get('/stock-requests/{stockRequest}', [StockRequestController::class, 'show'])->whereNumber('stockRequest')->name('stock-requests.show');

// D-06 to D-09, D-40: list and search your own customers, find a returning customer by phone,
// register a new one with consent, and read a customer's history (D-07). A phone to look up
// goes in a POST body, never a URL (X-14).
Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
Route::post('/customers/lookup', [CustomerController::class, 'lookup'])->name('customers.lookup');
Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
Route::get('/customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
Route::get('/customers/{customer}/history', [CustomerController::class, 'history'])->whereNumber('customer')->name('customers.history');

// S-93, S-106: the only way a screening enters the system. Idempotent on idempotency_key.
Route::post('/screenings', [ScreeningController::class, 'store'])->name('screenings.store');
