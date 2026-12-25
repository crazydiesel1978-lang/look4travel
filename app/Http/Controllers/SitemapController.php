<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Tour;
use App\Services\Infoflot\CruiseCatalog;
use App\Support\ConcertCatalog;
use App\Support\Seo;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(CruiseCatalog $cruises): Response
    {
        $now = now()->toAtomString();

        $urls = [
            ['loc' => Seo::canonical('/'), 'changefreq' => 'daily', 'priority' => '1.0', 'lastmod' => $now],
            ['loc' => Seo::canonical('/blog'), 'changefreq' => 'daily', 'priority' => '0.8', 'lastmod' => $now],
            ['loc' => Seo::canonical('/stati'), 'changefreq' => 'weekly', 'priority' => '0.8', 'lastmod' => $now],
            ['loc' => Seo::canonical('/stati?destination=turkey'), 'changefreq' => 'weekly', 'priority' => '0.75', 'lastmod' => $now],
            ['loc' => Seo::canonical('/stati?destination=vietnam'), 'changefreq' => 'weekly', 'priority' => '0.75', 'lastmod' => $now],
            ['loc' => Seo::canonical('/stati?destination=thailand'), 'changefreq' => 'weekly', 'priority' => '0.75', 'lastmod' => $now],
            ['loc' => Seo::canonical('/stati?destination=egypt'), 'changefreq' => 'weekly', 'priority' => '0.75', 'lastmod' => $now],
            ['loc' => Seo::canonical('/landingcruise'), 'changefreq' => 'daily', 'priority' => '0.8', 'lastmod' => $now],
        ];

        foreach ($cruises->sitemapCruiseIds() as $cruiseId) {
            $urls[] = [
                'loc' => Seo::canonical('/landingcruise/'.$cruiseId),
                'changefreq' => 'daily',
                'priority' => '0.75',
                'lastmod' => $now,
            ];
        }

        BlogPost::query()
            ->published()
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->get(['id', 'posted_at', 'updated_at'])
            ->each(function (BlogPost $post) use (&$urls): void {
                $urls[] = [
                    'loc' => Seo::canonical('/blog/'.$post->id),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                    'lastmod' => optional($post->updated_at ?? $post->posted_at)->toAtomString(),
                ];
            });

        Article::query()
            ->published()
            ->orderByDesc('published_at')
            ->get(['slug', 'published_at', 'updated_at'])
            ->each(function (Article $article) use (&$urls): void {
                $urls[] = [
                    'loc' => Seo::canonical('/stati/'.$article->slug),
                    'changefreq' => 'monthly',
                    'priority' => '0.75',
                    'lastmod' => optional($article->updated_at ?? $article->published_at)->toAtomString(),
                ];
            });

        Page::query()
            ->where('is_published', true)
            ->whereNotIn('slug', ['cabinet', 'contacts'])
            ->orderBy('slug')
            ->get(['slug', 'updated_at'])
            ->each(function (Page $page) use (&$urls): void {
                $urls[] = [
                    'loc' => Seo::canonical('/'.$page->slug),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                    'lastmod' => optional($page->updated_at)->toAtomString(),
                ];
            });

        $urls[] = [
            'loc' => Seo::canonical('/poleznye-ssylki/pamyatka'),
            'changefreq' => 'monthly',
            'priority' => '0.65',
            'lastmod' => $now,
        ];

        $urls[] = [
            'loc' => Seo::canonical('/poleznye-ssylki/proverka-pasporta'),
            'changefreq' => 'monthly',
            'priority' => '0.7',
            'lastmod' => $now,
        ];

        foreach (array_keys(config('country_entry_guides', [])) as $countrySlug) {
            $urls[] = [
                'loc' => Seo::canonical('/poleznye-ssylki/proverka-pasporta/'.$countrySlug),
                'changefreq' => 'monthly',
                'priority' => '0.65',
                'lastmod' => $now,
            ];
        }

        $urls[] = [
            'loc' => Seo::canonical('/koncerty-i-shou'),
            'changefreq' => 'daily',
            'priority' => '0.8',
            'lastmod' => $now,
        ];

        foreach (ConcertCatalog::all() as $event) {
            $urls[] = [
                'loc' => Seo::canonical('/koncerty-i-shou/'.$event['slug']),
                'changefreq' => 'weekly',
                'priority' => '0.75',
                'lastmod' => $now,
            ];
        }

        foreach (array_keys(config('country_entry_guides', [])) as $countrySlug) {
            $urls[] = [
                'loc' => Seo::canonical('/poleznye-ssylki/'.$countrySlug),
                'changefreq' => 'monthly',
                'priority' => '0.6',
                'lastmod' => $now,
            ];
        }

        Tour::query()
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->orderByDesc('updated_at')
            ->get(['slug', 'updated_at', 'parsed_at'])
            ->each(function (Tour $tour) use (&$urls): void {
                $urls[] = [
                    'loc' => Seo::canonical('/tours/'.$tour->slug),
                    'changefreq' => 'weekly',
                    'priority' => '0.9',
                    'lastmod' => optional($tour->updated_at ?? $tour->parsed_at)->toAtomString(),
                ];
            });

        $xml = view('seo.sitemap', ['urls' => $urls])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }
}
