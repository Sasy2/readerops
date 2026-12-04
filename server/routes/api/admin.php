<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\AuditLogController;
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
// A-55: search the audit log. Read only: no route edits or deletes an entry (A-56).
Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
