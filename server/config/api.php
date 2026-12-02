<?php

return [

    /*
     * X-12: requests per minute to /api/* for each signed-in user, or for each IP address
     * when signed out. Over the limit the API answers 429 with a Retry-After header.
     */
    'rate_limit_per_minute' => (int) env('API_RATE_LIMIT_PER_MINUTE', 60),

];
