<?php

use App\Http\Controllers\Distributor\AllocationController;
use App\Http\Controllers\Distributor\CreditController;
use App\Http\Controllers\Distributor\CustomerController;
use App\Http\Controllers\Distributor\ReferralController;
use App\Http\Controllers\Distributor\SaleController;
use App\Http\Controllers\Distributor\ScreeningController;
use App\Http\Controllers\Distributor\StatementController;
use App\Http\Controllers\Distributor\StatsController;
use App\Http\Controllers\Distributor\StockController;
use App\Http\Controllers\Distributor\StockRequestController;
use App\Http\Controllers\Distributor\SyncController;
use App\Http\Controllers\Distributor\WalkAwayController;
use Illuminate\Support\Facades\Route;

/*
 * Distributor endpoints: served under /api/distributor and named distributor.*. Every
 * route here is only reachable by a signed-in, active distributor: routes/api.php wraps
 * this file in auth.supabase + role:distributor. A route that loads a record must still
 * authorize it (a policy extending App\Policies\DistributorOwnedPolicy), so a distributor
 * only ever sees their own data.
 */

// D-22, D-25: the stock I hold, with the low-stock warning.
Route::get('/stock', [StockController::class, 'index'])->name('stock.index');

// D-23, A-21, A-41, A-60: stock sent to me, and confirming what arrived.
Route::get('/allocations', [AllocationController::class, 'index'])->name('allocations.index');
Route::get('/allocations/{allocation}', [AllocationController::class, 'show'])->whereNumber('allocation')->name('allocations.show');
Route::post('/allocations/{allocation}/confirm', [AllocationController::class, 'confirm'])->whereNumber('allocation')->name('allocations.confirm');

// D-24: ask Eyecon for more stock of a lens power, and see your own requests.
Route::get('/stock-requests', [StockRequestController::class, 'index'])->name('stock-requests.index');
Route::post('/stock-requests', [StockRequestController::class, 'store'])->name('stock-requests.store');
Route::get('/stock-requests/{stockRequest}', [StockRequestController::class, 'show'])->whereNumber('stockRequest')->name('stock-requests.show');

// D-41 to D-43: what I owe, each unpaid allocation's due date, and my repayments. Read-only.
Route::get('/credit', [CreditController::class, 'show'])->name('credit.show');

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

// D-26 to D-30, S-89, S-90: sell a pair against a same-day BUY screening. Idempotent (X-06).
Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');

// D-31, S-88: a customer who left because their power was out of stock. Idempotent (X-06).
Route::post('/walk-aways', [WalkAwayController::class, 'store'])->name('walk-aways.store');

// D-37, D-39: the offline queue in one call, with a result per record. Idempotent (X-06).
Route::post('/sync', [SyncController::class, 'store'])->name('sync.store');

// D-34, D-35: follow up the referrals assigned to you and record how each ended.
Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
Route::get('/referrals/{referral}', [ReferralController::class, 'show'])->whereNumber('referral')->name('referrals.show');
Route::post('/referrals/{referral}/outcome', [ReferralController::class, 'recordOutcome'])->whereNumber('referral')->name('referrals.outcome');

// D-32: my screenings, sales, walk-aways and earnings, this month and last.
Route::get('/stats', [StatsController::class, 'show'])->name('stats.show');

// D-33, A-48: my monthly commission statements, and this month's pending vs verified (D-32).
Route::get('/statements', [StatementController::class, 'index'])->name('statements.index');
Route::get('/statements/{statement}', [StatementController::class, 'show'])->whereNumber('statement')->name('statements.show');
