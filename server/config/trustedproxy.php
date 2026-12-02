<?php

return [

    /*
     * Proxies (load balancers) allowed to tell Laravel the client's real IP and scheme via
     * X-Forwarded-* headers. Read by Laravel's TrustProxies middleware.
     *
     * Unset: trust none (local development). In production behind a TLS-terminating proxy,
     * set the proxy's IPs (comma-separated), or `*` for the proxy that connected, otherwise
     * every request looks like plain HTTP and the HTTPS redirect loops. Never trust proxies
     * the API is not behind: clients could then fake their IP to dodge the rate limit.
     */
    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
