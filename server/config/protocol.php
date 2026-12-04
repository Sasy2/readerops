<?php

return [

    /*
     * A-78: the reading-glasses powers Eyecon fits and stocks, in dioptres. Stock is counted per
     * power, so a received power must be one of these. Lenses are made in quarter-dioptre steps.
     * The range comes from the active protocol version (power_min, power_max); this one is used
     * only until a version is published. Same values as the client's default protocol.
     */
    'power_range' => ['min' => 1.0, 'max' => 3.0],
    'power_step' => 0.25,

];
