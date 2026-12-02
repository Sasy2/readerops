<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * X-12: in production, plain HTTP requests are redirected to HTTPS so tokens and customer
 * data never travel unencrypted. 308 (not 301) keeps the method and body, so a POST is
 * re-sent as a POST. Behind a TLS-terminating proxy this relies on TRUSTED_PROXIES.
 */
class RedirectToHttps
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && ! $request->isSecure()) {
            return redirect()->to('https://'.$request->getHttpHost().$request->getRequestUri(), 308);
        }

        return $next($request);
    }
}
