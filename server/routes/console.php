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

// C-05, C-08: one reminder SMS per referral still open after SMS_REFERRAL_REMINDER_DAYS (7).
// Never to an opted-out customer or a deleted phone; each referral is stamped, so never twice.
Schedule::command('sms:send-referral-reminders')->daily()->withoutOverlapping();

// C-06, C-08: one second-pair offer SMS per sale, SMS_SECOND_PAIR_OFFER_DAYS (30) after it.
// Same rules as the reminder: opted-out and deleted customers skipped, each sale stamped.
Schedule::command('sms:send-second-pair-offers')->daily()->withoutOverlapping();
