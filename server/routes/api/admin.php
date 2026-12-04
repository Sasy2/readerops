<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ProtocolVersionController;
use App\Http\Controllers\Admin\PriceSettingController;
use Illuminate\Support\Facades\Route;

/*
 * Admin endpoints: served under /api/admin and named admin.*. Every route here is only
 * reachable by a signed-in, active admin: routes/api.php wraps this file in
 * auth.supabase + role:admin, so don't add those middleware again here.
 */

// A-52, A-53: admins manage other admins.
Route::post('/admins', [AdminAccountController::class, 'store'])->name('admins.store');
Route::delete('/admins/{admin}', [AdminAccountController::class, 'destroy'])->whereUuid('admin')->name('admins.destroy');

// A-55: search the audit log. Read only: no route edits or deletes an entry (A-56).
Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

// A-12 to A-14, A-68: protocol versions. Drafts are edited; publishing needs a reviewer and
// freezes the version. There is no delete: screenings name the version they ran under.
Route::prefix('protocol-versions')->name('protocol-versions.')->whereNumber('protocolVersion')->group(function (): void {
    Route::get('/', [ProtocolVersionController::class, 'index'])->name('index');
    Route::post('/', [ProtocolVersionController::class, 'store'])->name('store');
    Route::get('/{protocolVersion}', [ProtocolVersionController::class, 'show'])->name('show');
    Route::put('/{protocolVersion}', [ProtocolVersionController::class, 'update'])->name('update');
    Route::post('/{protocolVersion}/publish', [ProtocolVersionController::class, 'publish'])->name('publish');
});
// A-15, A-16, A-17, A-59: prices, commission and unit cost. Changes are audited (X-07).
Route::get('/price-settings', [PriceSettingController::class, 'show'])->name('price-settings.show');
Route::put('/price-settings', [PriceSettingController::class, 'update'])->name('price-settings.update');
