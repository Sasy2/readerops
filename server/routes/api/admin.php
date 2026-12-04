<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\SmsMessageController;
use App\Http\Controllers\Admin\SmsTemplateController;
use Illuminate\Support\Facades\Route;

/*
 * Admin endpoints: served under /api/admin and named admin.*. Every route here is only
 * reachable by a signed-in, active admin: routes/api.php wraps this file in
 * auth.supabase + role:admin, so don't add those middleware again here.
 */

// A-52, A-53: admins manage other admins.
Route::post('/admins', [AdminAccountController::class, 'store'])->name('admins.store');
Route::delete('/admins/{admin}', [AdminAccountController::class, 'destroy'])->whereUuid('admin')->name('admins.destroy');

// A-57, A-58: the SMS texts, and the delivery status of every SMS sent.
Route::get('/sms-templates', [SmsTemplateController::class, 'index'])->name('sms-templates.index');
Route::put('/sms-templates/{template}', [SmsTemplateController::class, 'update'])->name('sms-templates.update');
Route::get('/sms-messages', [SmsMessageController::class, 'index'])->name('sms-messages.index');
