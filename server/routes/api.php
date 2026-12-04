<?php

use App\Http\Controllers\ActiveProtocolController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\MeController;
use Illuminate\Support\Facades\Route;

// Every route here is served under /api and documented in Swagger at /docs/api.
// Only the routes in this first block are public; everything else needs a Supabase token.
Route::get('/health', HealthController::class)->name('health');

// docs/auth.md: a verified token and an active profile, then the role for each area.
Route::middleware('auth.supabase')->group(function (): void {
    // Any signed-in user, whatever their role.
    Route::get('/me', MeController::class)->name('me');

    // A-13: the protocol screenings run under now. Distributors' phones need it to screen,
    // admins to see it, so it sits outside both role areas.
    Route::get('/protocol/active', ActiveProtocolController::class)
        ->middleware('role:admin,distributor')->name('protocol.active');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')
        ->group(base_path('routes/api/admin.php'));

    Route::prefix('distributor')->name('distributor.')->middleware('role:distributor')
        ->group(base_path('routes/api/distributor.php'));
});
