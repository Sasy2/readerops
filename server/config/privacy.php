<?php

return [

    /*
     * X-16: days after a customer's last screening before their name and phone are deleted
     * automatically (`php artisan customers:anonymise-expired`, run daily). The period is an
     * open question (Q-29), so it is off until CUSTOMER_RETENTION_DAYS is set.
     */
    'customer_retention_days' => filled(env('CUSTOMER_RETENTION_DAYS')) ? (int) env('CUSTOMER_RETENTION_DAYS') : null,

];
