<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        if (! Seo::indexingAllowed()) {
            return response("User-agent: *\nDisallow: /\n", 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Cache-Control' => 'public, max-age=3600',
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            ]);
        }

        $blockedAgents = [
            'ClaudeBot',
            'Amazonbot',
            'GPTBot',
            'CCBot',
            'Bytespider',
            'PetalBot',
            'DotBot',
            'GeedoShopProductFinder',
            'GeedoProductSearch',
            'ImagesiftBot',
            'Scrapy',
        ];

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /cabinet',
            'Disallow: /max/',
            'Disallow: /livewire',
            'Disallow: /livewire-',
            'Crawl-delay: 2',
            '',
        ];

        foreach ($blockedAgents as $agent) {
            $lines[] = 'User-agent: '.$agent;
            $lines[] = 'Disallow: /';
            $lines[] = '';
        }

        $lines[] = 'Sitemap: '.Seo::canonical('/sitemap.xml');
        $lines[] = 'LLMs: '.Seo::canonical('/llms.txt');
        $lines[] = '';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
