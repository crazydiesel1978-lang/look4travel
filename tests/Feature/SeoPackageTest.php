<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Tour;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoPackageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        config([
            'app.url' => 'http://look4travel.ru',
            'seo.canonical_host' => 'look4travel.ru',
            'seo.force_https' => false,
            'services.infoflot.key' => 'test-key',
            'services.infoflot.url' => 'https://restapi.infoflot.com',
        ]);
        Cache::forget('infoflot.home.nearest.v5');
        Http::fake([
            'https://restapi.infoflot.com/*' => Http::response(['data' => []], 200),
        ]);
    }

    public function test_home_has_stable_title_meta_og_and_schema(): void
    {
        $response = $this->get('/');
        $response
            ->assertOk()
            ->assertSee('<title>Look4travel — туры и круизы из России</title>', false)
            ->assertSee('name="description"', false)
            ->assertSee('Подбор туров и круизов онлайн', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('TravelAgency', false)
            ->assertSee('WebSite', false)
            ->assertSee('<h1 class="visually-hidden">Туры и круизы из России</h1>', false);

        $this->assertSame(1, preg_match_all('/<h1\b/i', $response->getContent()));
    }

    public function test_contacts_redirects_to_contakt_and_stays_out_of_sitemap(): void
    {
        Page::query()->updateOrCreate(
            ['slug' => 'contacts'],
            ['title' => 'Контакты', 'body' => 'placeholder', 'is_published' => true],
        );
        Page::query()->updateOrCreate(
            ['slug' => 'contakt'],
            ['title' => 'Контакты', 'body' => 'Контакты', 'is_published' => true],
        );

        $this->get('/contacts')
            ->assertRedirect('/contakt');

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertSee(Seo::canonical('/contakt'), false);
        $this->assertStringNotContainsString(Seo::canonical('/contacts'), $sitemap->getContent());
    }

    public function test_sitemap_lists_home_pages_and_tours(): void
    {
        $tour = Tour::query()->create([
            'source_url' => 'https://example.com/seo-tour-china',
            'title' => 'SEO Tour China',
            'slug' => 'seo-tour-china',
            'country' => 'Китай',
            'is_popular' => true,
        ]);

        Page::query()->firstOrCreate(
            ['slug' => 'kitaj'],
            ['title' => 'Китай', 'body' => 'Китай', 'is_published' => true],
        );

        $blogPost = BlogPost::query()->create([
            'max_message_id' => 'mid-sitemap-seo',
            'max_url' => 'https://max.ru/look4travel/sitemap',
            'text' => 'Паттайя зимой: отели у моря',
            'posted_at' => now(),
            'is_published' => true,
        ]);

        Cache::put('infoflot.sitemap.cruise_ids.v1', [15, 42], 600);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee(Seo::canonical('/'), false);
        $response->assertSee(Seo::canonical('/blog'), false);
        $response->assertSee(Seo::canonical('/blog/'.$blogPost->id), false);
        $response->assertSee(Seo::canonical('/landingcruise'), false);
        $response->assertSee(Seo::canonical('/landingcruise/15'), false);
        $response->assertSee(Seo::canonical('/landingcruise/42'), false);
        $response->assertSee(Seo::canonical('/tours/'.$tour->slug), false);
        $response->assertSee(Seo::canonical('/kitaj'), false);
        $response->assertSee(Seo::canonical('/koncerty-i-shou'), false);
        $this->assertStringContainsString('/koncerty-i-shou/', $response->getContent());
    }

    public function test_robots_txt_points_to_sitemap_and_blocks_admin(): void
    {
        $this->get('http://look4travel.ru/robots.txt')
            ->assertOk()
            ->assertSee('User-agent: *', false)
            ->assertSee('Allow: /', false)
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Disallow: /cabinet', false)
            ->assertSee('Crawl-delay: 2', false)
            ->assertSee("User-agent: ClaudeBot\nDisallow: /", false)
            ->assertSee("User-agent: Amazonbot\nDisallow: /", false)
            ->assertSee('Sitemap: '.Seo::canonical('/sitemap.xml'), false)
            ->assertSee('LLMs: '.Seo::canonical('/llms.txt'), false);
    }

    public function test_dev_host_is_closed_from_indexing(): void
    {
        $this->get('https://dev.look4travel.ru/robots.txt')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee("User-agent: *\nDisallow: /", false)
            ->assertDontSee('Allow: /', false)
            ->assertDontSee('Sitemap:', false);

        $this->get('https://dev.look4travel.ru/')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('name="robots" content="noindex,nofollow,noarchive"', false)
            ->assertDontSee('name="robots" content="index,follow', false);
    }

    public function test_llms_txt_covers_blog_and_china(): void
    {
        BlogPost::query()->create([
            'max_message_id' => 'mid-llms-seo',
            'max_url' => 'https://max.ru/look4travel/llms',
            'text' => "Хайнань\nЗимой у моря на Санье",
            'posted_at' => now(),
            'is_published' => true,
        ]);

        Tour::query()->create([
            'source_url' => 'https://example.com/llms-china-tour',
            'title' => 'Пекин и Шанхай за неделю',
            'slug' => 'llms-pekin-shanhaj',
            'country' => 'Китай',
            'is_popular' => true,
            'nights' => 7,
            'price_from_rub' => 120000,
        ]);

        $this->get('/llms.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# Look4travel', false)
            ->assertSee('## Блог Look4travel', false)
            ->assertSee('## Китай', false)
            ->assertSee(Seo::canonical('/blog'), false)
            ->assertSee(Seo::canonical('/kitaj'), false)
            ->assertSee(Seo::canonical('/blog/llms.txt'), false)
            ->assertSee(Seo::canonical('/kitaj/llms.txt'), false);

        $this->get('/blog/llms.txt')
            ->assertOk()
            ->assertSee('# Блог Look4travel', false)
            ->assertSee('Юлии Марковой', false)
            ->assertSee('/blog/', false);

        $this->get('/kitaj/llms.txt')
            ->assertOk()
            ->assertSee('# Туры в Китай', false)
            ->assertSee(Seo::canonical('/kitaj'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/kitaj'), false)
            ->assertSee('Пекин и Шанхай за неделю', false)
            ->assertSee(Seo::canonical('/tours/llms-pekin-shanhaj'), false);

        $useful = $this->get('/poleznye-ssylki/llms.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# Полезные ссылки', false)
            ->assertSee(Seo::canonical('/poleznye-ssylki'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/pamyatka'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/proverka-pasporta'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/kitaj'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/vietnam'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/thailand'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/maldives'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/egypt'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/turkey'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/uae'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/sri-lanka'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/tanzania'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/indonesia'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/seychelles'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/mauritius'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/qatar'), false)
            ->assertSee(Seo::canonical('/svyaz'), false)
            ->assertSee(Seo::canonical('/oplata-kartoy'), false);

        $this->get('/poleznye-ssylki')
            ->assertOk()
            ->assertSee('rel="describedby"', false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/llms.txt'), false);
    }

    public function test_cabinet_page_is_not_indexable(): void
    {
        $this->get('http://look4travel.ru/cabinet')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet, noimageindex')
            ->assertSee('name="robots" content="noindex,nofollow,noarchive,nosnippet,noimageindex"', false);
    }

    public function test_tour_page_includes_tourist_trip_schema(): void
    {
        $tour = Tour::query()->create([
            'source_url' => 'https://example.com/grand-tour-beijing',
            'title' => 'Гранд тур Пекин Шанхай',
            'slug' => 'grand-tour-beijing',
            'country' => 'Китай',
            'route' => 'Пекин - Шанхай',
            'nights' => 7,
        ]);

        $this->get('/tours/'.$tour->slug)
            ->assertOk()
            ->assertSee('<title>Гранд тур Пекин Шанхай — Look4travel</title>', false)
            ->assertSee('TouristTrip', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('BreadcrumbList', false)
            ->assertSee('property="og:type" content="article"', false);
    }

    public function test_gift_page_includes_faq_schema(): void
    {
        $this->get('/gift')
            ->assertOk()
            ->assertSee('FAQPage', false)
            ->assertSee('Сколько действует сертификат?', false);
    }
}
