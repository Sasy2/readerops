<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AllocationController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CreditController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DemandActivityController;
use App\Http\Controllers\Admin\DistributorController;
use App\Http\Controllers\Admin\MetricsController;
use App\Http\Controllers\Admin\PriceSettingController;
use App\Http\Controllers\Admin\ProtocolVersionController;
use App\Http\Controllers\Admin\QualityFlagController;
use App\Http\Controllers\Admin\ReferralController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ScreeningController;
use App\Http\Controllers\Admin\SmsMessageController;
use App\Http\Controllers\Admin\SmsTemplateController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\StockRequestController;
use Illuminate\Support\Facades\Route;

/*
 * Admin endpoints: served under /api/admin and named admin.*. Every route here is only
 * reachable by a signed-in, active admin: routes/api.php wraps this file in
 * auth.supabase + role:admin, so don't add those middleware again here.
 */

// A-52, A-53: admins manage other admins.
Route::get('/admins', [AdminAccountController::class, 'index'])->name('admins.index');
Route::post('/admins', [AdminAccountController::class, 'store'])->name('admins.store');
Route::delete('/admins/{admin}', [AdminAccountController::class, 'destroy'])->whereUuid('admin')->name('admins.destroy');

// A-57, A-58: the SMS texts, and the delivery status of every SMS sent.
Route::get('/sms-templates', [SmsTemplateController::class, 'index'])->name('sms-templates.index');
Route::put('/sms-templates/{template}', [SmsTemplateController::class, 'update'])->name('sms-templates.update');
Route::get('/sms-messages', [SmsMessageController::class, 'index'])->name('sms-messages.index');
// A-01: admins manage the regions distributors work in.
Route::get('/regions', [RegionController::class, 'index'])->name('regions.index');
Route::post('/regions', [RegionController::class, 'store'])->name('regions.store');
Route::get('/regions/{region}', [RegionController::class, 'show'])->whereNumber('region')->name('regions.show');
Route::patch('/regions/{region}', [RegionController::class, 'update'])->whereNumber('region')->name('regions.update');
// A-01, A-02, A-07: admins register distributors, see them all and move them between regions.
Route::get('/distributors', [DistributorController::class, 'index'])->name('distributors.index');
Route::post('/distributors', [DistributorController::class, 'store'])->name('distributors.store');
Route::get('/distributors/{distributor}', [DistributorController::class, 'show'])->whereUuid('distributor')->name('distributors.show');
Route::patch('/distributors/{distributor}', [DistributorController::class, 'update'])->whereUuid('distributor')->name('distributors.update');
// A-03 to A-06: training date, deactivate and reset PIN.
Route::put('/distributors/{distributor}/training', [DistributorController::class, 'recordTraining'])->whereUuid('distributor')->name('distributors.training.update');
Route::post('/distributors/{distributor}/deactivate', [DistributorController::class, 'deactivate'])->whereUuid('distributor')->name('distributors.deactivate');
Route::put('/distributors/{distributor}/pin', [DistributorController::class, 'resetPin'])->whereUuid('distributor')->name('distributors.pin.update');
Route::get('/distributors/{distributor}/stock', [DistributorController::class, 'stock'])->whereUuid('distributor')->name('distributors.stock');
// A-55: search the audit log. Read only: no route edits or deletes an entry (A-56).
Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

// Stock by lens power: totals (A-23), receive (A-18), thresholds (A-24) and who is low (A-25).
Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
Route::post('/stock/receipts', [StockController::class, 'receive'])->name('stock.receipts.store');
// A-26, A-27: stock coming back from a distributor, or lost.
Route::post('/stock/returns', [StockController::class, 'returnToStore'])->name('stock.returns.store');
Route::post('/stock/write-offs', [StockController::class, 'writeOff'])->name('stock.write-offs.store');
Route::put('/stock/thresholds', [StockController::class, 'setThreshold'])->name('stock.thresholds.update');
Route::get('/stock/low', [StockController::class, 'low'])->name('stock.low');

// A-19 to A-21, A-61: stock sent to distributors, pending until they confirm it (D-23).
Route::get('/allocations', [AllocationController::class, 'index'])->name('allocations.index');
Route::post('/allocations', [AllocationController::class, 'store'])->name('allocations.store');
Route::get('/allocations/{allocation}', [AllocationController::class, 'show'])->whereNumber('allocation')->name('allocations.show');

// A-62 to A-67: what distributors owe for stock, and in-person repayments.
Route::get('/credit', [CreditController::class, 'index'])->name('credit.index');
Route::get('/distributors/{distributor}/credit', [CreditController::class, 'show'])->whereUuid('distributor')->name('distributors.credit');
Route::post('/distributors/{distributor}/repayments', [CreditController::class, 'recordRepayment'])->whereUuid('distributor')->name('distributors.repayments.store');

// D-24: what distributors have asked for.
Route::get('/stock-requests', [StockRequestController::class, 'index'])->name('stock-requests.index');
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

// A-45 to A-47: follow up every referral. The scorer raises them (#34); none are created or
// deleted here.
Route::prefix('referrals')->name('referrals.')->whereNumber('referral')->group(function (): void {
    Route::get('/', [ReferralController::class, 'index'])->name('index');
    Route::get('/{referral}', [ReferralController::class, 'show'])->name('show');
    Route::put('/{referral}/assignee', [ReferralController::class, 'assign'])->name('assign');
    Route::post('/{referral}/close', [ReferralController::class, 'close'])->name('close');
});

// C-09: delete a customer's name and phone on request; their screenings stay for statistics.
Route::delete('/customers/{customer}/personal-data', [CustomerController::class, 'deletePersonalData'])->whereNumber('customer')->name('customers.personal-data.destroy');

// A-36: any screening in full, for an admin to inspect.
Route::get('/screenings/{screening}', [ScreeningController::class, 'show'])->whereUuid('screening')->name('screenings.show');

// A-44: the integrity flags, filtered by distributor, type and date.
Route::get('/quality-flags', [QualityFlagController::class, 'index'])->name('quality-flags.index');

// A-29 to A-33: how the programme is doing, for the analytics screens.
Route::get('/metrics/usage', [MetricsController::class, 'usage'])->name('metrics.usage');
// A-34: the numbers the D-Prize report needs.
Route::get('/metrics/dprize', [MetricsController::class, 'dprize'])->name('metrics.dprize');

// A-37: outreach that builds demand for screenings: when, where and how many it reached.
Route::get('/demand-activities', [DemandActivityController::class, 'index'])->name('demand-activities.index');
Route::post('/demand-activities', [DemandActivityController::class, 'store'])->name('demand-activities.store');
