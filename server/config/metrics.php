<?php

/*
 * Definitions behind the D-Prize metric set (A-34) that the requirements leave open (Q-24).
 * Starting points to confirm with the programme team; change them here, not in code.
 */
return [

    'dprize' => [

        // Hub attrition: a trained distributor has stopped when they screened no one in this
        // many days ending on the period's last day. Only distributors trained at least this
        // many days before it are judged, so someone trained last week isn't counted as stopped.
        'stopped_after_days' => 30,

        // Demand-building SMS: the templates (App\Enums\SmsTemplateKey values) that invite
        // people to buy. Receipts, referral notes and aftercare are not demand-building.
        'demand_sms_templates' => ['second_pair_offer'],

    ],

];
