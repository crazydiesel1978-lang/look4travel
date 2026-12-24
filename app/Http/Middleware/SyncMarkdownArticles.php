<?php

namespace App\Http\Middleware;

use App\Support\SyncMarkdownArticles as SyncArticles;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SyncMarkdownArticles
{
    public function __construct(private SyncArticles $articles) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->articles->handle();

        return $next($request);
    }
}
