<?php

/*
 * Admin endpoints: served under /api/admin and named admin.*. Every route here is only
 * reachable by a signed-in, active admin: routes/api.php wraps this file in
 * auth.supabase + role:admin, so don't add those middleware again here.
 *
 * Example: Route::get('/distributors', [DistributorController::class, 'index'])->name('distributors.index');
 */
