<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleAggressiveBots
{
    /**
     * Scrapers that hammer PHP pages and compete with real visitors for Apache workers.
     * Search engines (Googlebot / Yandex) are intentionally not listed.
     *
     * @var list<string>
     */
    private const AGENTS = [
        'ClaudeBot',
        'Amazonbot',
        'GeedoShopProductFinder',
        'GeedoProductSearch',
        'GPTBot',
        'CCBot',
        'Bytespider',
        'PetalBot',
        'DotBot',
        'DataForSeoBot',
        'meta-externalagent',
        'FacebookBot',
        'ImagesiftBot',
        'Scrapy',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $ua = (string) $request->userAgent();
        if ($ua === '' || ! $this->isAggressive($ua)) {
            return $next($request);
        }

        $key = 'aggressive-bot:'.sha1(mb_strtolower($ua).'|'.$request->ip());
        $maxAttempts = 8;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return response('Too Many Requests', 429, [
                'Retry-After' => (string) max(1, RateLimiter::availableIn($key)),
                'Cache-Control' => 'no-store',
            ]);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }

    private function isAggressive(string $ua): bool
    {
        foreach (self::AGENTS as $agent) {
            if (stripos($ua, $agent) !== false) {
                return true;
            }
        }

        return false;
    }
}
