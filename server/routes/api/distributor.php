<?php

use App\Http\Controllers\Distributor\ReferralController;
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

// S-93, S-106: the only way a screening enters the system. Idempotent on idempotency_key.
Route::post('/screenings', [ScreeningController::class, 'store'])->name('screenings.store');

// D-34, D-35: follow up the referrals assigned to you and record how each ended.
Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
Route::get('/referrals/{referral}', [ReferralController::class, 'show'])->whereNumber('referral')->name('referrals.show');
Route::post('/referrals/{referral}/outcome', [ReferralController::class, 'recordOutcome'])->whereNumber('referral')->name('referrals.outcome');
