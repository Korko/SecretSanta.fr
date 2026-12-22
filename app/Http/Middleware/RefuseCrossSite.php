<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Another site can't make its visitors send draws, each from their own address: the limits are per address.
// Not Laravel's PreventRequestForgery: it needs a session, or refuses the browsers that don't tell where a request
// comes from (Safari before 16.4)
final class RefuseCrossSite
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(! $request->isMethodSafe() && $request->header('Sec-Fetch-Site') === 'cross-site', 403);

        return $next($request);
    }
}
