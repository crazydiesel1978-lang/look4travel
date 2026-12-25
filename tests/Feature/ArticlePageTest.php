<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\MenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticlePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_articles_index_and_turkey_filter(): void
    {
        Article::query()->updateOrCreate(
            ['slug' => 'turkey-test-article'],
            [
                'title' => 'Тестовая статья про Турцию',
                'excerpt' => 'Краткое описание тестовой статьи про курорты Турции.',
                'body' => str_repeat("Анталья и Кемер — разные характеры отдыха.\n\n", 800),
                'cover' => '/images/destinations/turkey.jpg',
                'destination' => 'turkey',
                'published_at' => now(),
                'is_published' => true,
                'sort_order' => 1,
            ],
        );

        $this->get('/stati')
            ->assertOk()
            ->assertSee('Статьи')
            ->assertSee('Тестовая статья про Турцию')
            ->assertSee('/stati/turkey-test-article', false);

        $this->get('/stati?destination=turkey')
            ->assertOk()
            ->assertSee('Статьи про Турцию')
            ->assertSee('Тестовая статья про Турцию');

        Article::query()->updateOrCreate(
            ['slug' => 'vietnam-test-article'],
            [
                'title' => 'Тестовая статья про Вьетнам',
                'excerpt' => 'Краткое описание тестовой статьи про курорты Вьетнама.',
                'body' => str_repeat("Нячанг и Фукуок — разные характеры отдыха.\n\n", 800),
                'cover' => '/images/destinations/vietnam.jpg',
                'destination' => 'vietnam',
                'published_at' => now()->subDay(),
                'is_published' => true,
                'sort_order' => 101,
            ],
        );

        $this->get('/stati?destination=vietnam')
            ->assertOk()
            ->assertSee('Статьи про Вьетнам')
            ->assertSee('Тестовая статья про Вьетнам')
            ->assertSee('/vietnam', false);

        Article::query()->updateOrCreate(
            ['slug' => 'thailand-test-article'],
            [
                'title' => 'Тестовая статья про Таиланд',
                'excerpt' => 'Краткое описание тестовой статьи про курорты Таиланда.',
                'body' => str_repeat("Пхукет и Паттайя — разные характеры отдыха.\n\n", 800),
                'cover' => '/images/destinations/thailand.jpg',
                'destination' => 'thailand',
                'published_at' => now()->subDay(),
                'is_published' => true,
                'sort_order' => 201,
            ],
        );

        $this->get('/stati?destination=thailand')
            ->assertOk()
            ->assertSee('Статьи про Таиланд')
            ->assertSee('Тестовая статья про Таиланд')
            ->assertSee('/thailand', false);

        Article::query()->updateOrCreate(
            ['slug' => 'egypt-test-article'],
            [
                'title' => 'Тестовая статья про Египет',
                'excerpt' => 'Краткое описание тестовой статьи про курорты Египта.',
                'body' => str_repeat("Хургада и Шарм — разные характеры отдыха.\n\n", 800),
                'cover' => '/images/destinations/egypt.jpg',
                'destination' => 'egypt',
                'published_at' => now(),
                'is_published' => true,
                'sort_order' => 301,
            ],
        );

        $this->get('/stati?destination=egypt')
            ->assertOk()
            ->assertSee('Статьи про Египет')
            ->assertSee('Тестовая статья про Египет')
            ->assertSee('/egypt', false);
    }

    public function test_article_show_page_has_seo_and_body(): void
    {
        $article = Article::query()->updateOrCreate(
            ['slug' => 'turkey-show-article'],
            [
                'title' => 'Как выбрать курорт в Турции',
                'excerpt' => 'Сравнение Антальи, Кемера, Белека и Сиде для разных типов отдыха.',
                'body' => "## Кому какой курорт\n\n".str_repeat('Практический совет для туристов Look4travel. ', 400)."\n\n## Когда лучше ехать\n\nБархатный сезон часто комфортнее пика жары.\n",
                'cover' => '/images/articles/turkey-kurorty.jpg',
                'destination' => 'turkey',
                'published_at' => now()->subDay(),
                'is_published' => true,
                'sort_order' => 2,
            ],
        );

        $this->get('/stati/'.$article->slug)
            ->assertOk()
            ->assertSee('Как выбрать курорт в Турции')
            ->assertSee('Кому какой курорт')
            ->assertSee('/turkey', false)
            ->assertSee('/images/articles/turkey-kurorty.jpg', false)
            ->assertSee('og:type', false)
            ->assertSee('article:published_time', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('Article', false)
            ->assertSee('FAQPage', false)
            ->assertSee('Сравнение Антальи, Кемера, Белека и Сиде', false);
    }

    public function test_thailand_article_show_page_has_destination_cta(): void
    {
        $article = Article::query()->updateOrCreate(
            ['slug' => 'thailand-show-article'],
            [
                'title' => 'Как выбрать курорт в Таиланде',
                'excerpt' => 'Сравнение Паттайи, Пхукета, Самуи и Краби для разных типов отдыха.',
                'body' => "## Кому какой курорт\n\n".str_repeat('Практический совет для туристов Look4travel. ', 400)."\n\n## Когда лучше ехать\n\nДля Пхукета обычно комфортнее ноябрь–апрель.\n",
                'cover' => '/images/articles/thailand-kurorty.jpg',
                'destination' => 'thailand',
                'published_at' => now()->subDay(),
                'is_published' => true,
                'sort_order' => 202,
            ],
        );

        $this->get('/stati/'.$article->slug)
            ->assertOk()
            ->assertSee('Как выбрать курорт в Таиланде')
            ->assertSee('Таиланд')
            ->assertSee('/thailand', false)
            ->assertSee('/poleznye-ssylki/thailand', false)
            ->assertSee('/images/articles/thailand-kurorty.jpg', false)
            ->assertSee('FAQPage', false);
    }

    public function test_articles_llms_and_sitemap_include_stati(): void
    {
        $this->get('/stati/llms.txt')
            ->assertOk()
            ->assertSee('Статьи — Look4travel', false)
            ->assertSee('/stati/', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/stati', false)
            ->assertSee('destination=turkey', false)
            ->assertSee('destination=vietnam', false)
            ->assertSee('destination=thailand', false)
            ->assertSee('destination=egypt', false);
    }

    public function test_header_contains_articles_menu_link(): void
    {
        MenuItem::query()->updateOrCreate(
            ['location' => 'header', 'url' => '/stati'],
            [
                'label' => 'Статьи',
                'sort_order' => 5,
                'is_active' => true,
                'open_in_new_tab' => false,
                'group_label' => null,
            ],
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('/stati', false)
            ->assertSee('Статьи');
    }
}
