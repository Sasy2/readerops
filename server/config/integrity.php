<?php

/*
 * Thresholds for integrity flags that the protocol version does not hold (S-108 to S-116,
 * A-39 to A-43). Flags never change an outcome; these only decide what an admin is shown.
 * The numbers are starting points to confirm with the programme team.
 */
return [

    // S-15: lux outside this range is flagged (the range from the first Integrity.php).
    'lux' => ['min' => 50, 'max' => 2000],

    // A-43: a calibration older than this when the screening starts is flagged.
    'calibration_max_age_days' => 30,

    // A-39: more customers than this registered by one distributor in an hour is flagged.
    'max_registrations_per_hour' => 10,

    // A-42: over the last `days`, a distributor with at least `min_screenings` screenings of
    // which more than `max_rate` ended INCOMPLETE is flagged.
    'abandon' => ['days' => 30, 'min_screenings' => 10, 'max_rate' => 0.3],

    // A-40: one phone (same calibration fingerprint) screening for several distributors
    // within this many days is flagged.
    'shared_device_days' => 30,

    // Answers are a repeated pattern when at least this many near answers follow one cycle
    // of 1 to 4 directions (e.g. up, up, up… or up, right, down, left, up…).
    'repeated_pattern_min_answers' => 10,

];
