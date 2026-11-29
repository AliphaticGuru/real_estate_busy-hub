<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoHeaders
{
    /**
     * Keep demo pages out of search indexes on every response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ((bool) config('demo.enabled')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
