<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\DemandActivityController;
use Illuminate\Support\Facades\Route;

/*
 * Admin endpoints: served under /api/admin and named admin.*. Every route here is only
 * reachable by a signed-in, active admin: routes/api.php wraps this file in
 * auth.supabase + role:admin, so don't add those middleware again here.
 */

// A-52, A-53: admins manage other admins.
Route::post('/admins', [AdminAccountController::class, 'store'])->name('admins.store');
Route::delete('/admins/{admin}', [AdminAccountController::class, 'destroy'])->whereUuid('admin')->name('admins.destroy');

// A-37: outreach activities that build demand.
Route::get('/demand-activities', [DemandActivityController::class, 'index'])->name('demand-activities.index');
Route::post('/demand-activities', [DemandActivityController::class, 'store'])->name('demand-activities.store');
