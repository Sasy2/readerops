<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// X-16: delete expired customers' personal data. Does nothing until a retention period is set (Q-29).
Schedule::command('customers:anonymise-expired')->daily();
