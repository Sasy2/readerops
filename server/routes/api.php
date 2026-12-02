<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// Every route here is served under /api and documented in Swagger at /docs/api.
Route::get('/health', HealthController::class)->name('health');
