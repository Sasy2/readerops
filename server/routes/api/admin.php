<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\RegionController;
use Illuminate\Support\Facades\Route;

/*
 * Admin endpoints: served under /api/admin and named admin.*. Every route here is only
 * reachable by a signed-in, active admin: routes/api.php wraps this file in
 * auth.supabase + role:admin, so don't add those middleware again here.
 */

// A-52, A-53: admins manage other admins.
Route::post('/admins', [AdminAccountController::class, 'store'])->name('admins.store');
Route::delete('/admins/{admin}', [AdminAccountController::class, 'destroy'])->whereUuid('admin')->name('admins.destroy');

// A-01: admins manage the regions distributors work in.
Route::get('/regions', [RegionController::class, 'index'])->name('regions.index');
Route::post('/regions', [RegionController::class, 'store'])->name('regions.store');
Route::get('/regions/{region}', [RegionController::class, 'show'])->whereNumber('region')->name('regions.show');
Route::patch('/regions/{region}', [RegionController::class, 'update'])->whereNumber('region')->name('regions.update');
