<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CachePublicPage
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldCache($request)) {
            return $next($request);
        }

        $key = 'page:'.sha1($request->getUri());
        $cached = Cache::get($key);
        if (is_array($cached) && isset($cached['content'], $cached['content_type'])) {
            $content = $this->refreshCsrf((string) $cached['content']);

            return response($content, 200, [
                'Content-Type' => $cached['content_type'],
                'X-Page-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);
        if ($response->getStatusCode() === 200 && is_string($response->getContent())) {
            Cache::put($key, [
                'content' => $response->getContent(),
                'content_type' => (string) $response->headers->get('Content-Type', 'text/html; charset=UTF-8'),
            ], (int) config('services.page_cache_ttl', 60));
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    private function shouldCache(Request $request): bool
    {
        if (! (bool) config('services.page_cache', true)) {
            return false;
        }

        if (! $request->isMethod('GET') || $request->ajax() || $request->user()) {
            return false;
        }

        if ($request->is(
            'admin',
            'admin/*',
            'livewire/*',
            'api/*',
            'up',
            'health',
            'sitemap.xml',
            'robots.txt',
            'llms.txt',
            '*/llms.txt',
        )) {
            return false;
        }

        return true;
    }

    private function refreshCsrf(string $html): string
    {
        $token = csrf_token();
        $html = preg_replace(
            '/<meta name="csrf-token" content="[^"]*"/i',
            '<meta name="csrf-token" content="'.$token.'"',
            $html,
        ) ?? $html;

        return preg_replace(
            '/name="_token" value="[^"]*"/i',
            'name="_token" value="'.$token.'"',
            $html,
        ) ?? $html;
    }
}
