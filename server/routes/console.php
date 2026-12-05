<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// X-16: delete expired customers' personal data. Does nothing until a retention period is set (Q-29).
Schedule::command('customers:anonymise-expired')->daily();

// A-39, A-40, A-42: flag patterns across a distributor's records for admins to review.
Schedule::command('integrity:check-distributors')->hourly();

// A-48: last month's commission statements, early on the 1st (Ghana time is UTC). Idempotent
// (X-06), so a rerun after a failure is safe.
Schedule::command('commission:generate-statements')->monthlyOn(1, '01:00');
