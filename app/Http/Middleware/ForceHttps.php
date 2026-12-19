<?php

namespace App\Http\Middleware;

use App\Support\Seo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Seo::forceHttps()) {
            return $next($request);
        }

        if ($request->secure()) {
            return $next($request);
        }

        // Avoid breaking local artisan serve / health checks behind plain HTTP during setup.
        if (app()->environment('local') && $request->getHost() === 'localhost') {
            return $next($request);
        }

        $url = 'https://'.$request->getHttpHost().$request->getRequestUri();

        return redirect()->to($url, 301);
    }
}
