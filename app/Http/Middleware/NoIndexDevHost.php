<?php

namespace App\Http\Middleware;

use App\Support\Seo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NoIndexDevHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! Seo::indexingAllowed($request->getHost())) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}
