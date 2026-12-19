<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_blog_lists_posts_with_pagination_and_alternating_layout(): void
    {
        foreach (range(1, 7) as $index) {
            BlogPost::query()->create([
                'max_message_id' => 'mid-'.(1000 + $index),
                'max_url' => 'https://max.ru/look4travel/'.(1000 + $index),
                'text' => 'Пост номер '.$index.' про путешествия',
                'photos' => $index === 2
                    ? ['https://example.com/a.jpg', 'https://example.com/b.jpg']
                    : ['https://example.com/post-'.$index.'.jpg'],
                'posted_at' => now()->subDays(7 - $index),
                'is_published' => true,
            ]);
        }

        BlogPost::query()->create([
            'max_message_id' => 'mid-long',
            'max_url' => 'https://max.ru/look4travel/long',
            'text' => str_repeat('Длинный текст про путешествие. ', 20),
            'markup' => [
                ['type' => 'link', 'from' => 0, 'length' => 13, 'url' => 'https://look4travel.ru/tours'],
            ],
            'photos' => ['https://example.com/long.jpg'],
            'posted_at' => now(),
            'is_published' => true,
        ]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Блог')
            ->assertSee('Пост номер 7')
            ->assertSee('Пост номер 3')
            ->assertSee('Читать далее')
            ->assertSee('/blog/', false)
            ->assertSee('blog-feed', false)
            ->assertSee('blog-card', false)
            ->assertSee('data-blog-slider', false)
            ->assertDontSee('is-reverse')
            ->assertDontSee('Пост номер 1');

        $this->get('/blog?page=2')
            ->assertOk()
            ->assertSee('Пост номер 1')
            ->assertSee('Пост номер 2')
            ->assertDontSee('Пост номер 7')
            ->assertSee('rel="canonical"', false)
            ->assertSee('/blog?page=2', false)
            ->assertSee('страница 2', false);
    }

    public function test_home_shows_latest_blog_posts(): void
    {
        BlogPost::query()->create([
            'max_message_id' => 'mid-77',
            'max_url' => 'https://max.ru/look4travel/77',
            'text' => 'Свежий пост для главной',
            'photos' => ['https://example.com/home-blog.jpg'],
            'posted_at' => now(),
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Блог')
            ->assertSee('Свежий пост для главной')
            ->assertSee('/blog', false);
    }

    public function test_blog_is_empty_after_migration_wipe_without_sync(): void
    {
        $this->assertSame(0, BlogPost::query()->count());

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Пока нет публикаций', false);
    }

    public function test_blog_card_shows_views_and_counts_once_per_session(): void
    {
        $post = BlogPost::query()->create([
            'max_message_id' => 'mid-views',
            'max_url' => 'https://max.ru/look4travel/views',
            'text' => 'Пост со счётчиком просмотров',
            'photos' => ['https://example.com/views.jpg'],
            'posted_at' => now(),
            'is_published' => true,
            'views_count' => 2,
        ]);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('2 просмотра', false)
            ->assertSee('data-blog-view-url', false);

        $this->postJson(route('blog.view', $post))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'counted' => true,
                'views' => 3,
            ]);

        $this->postJson(route('blog.view', $post))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'counted' => false,
                'views' => 3,
            ]);

        $this->assertSame(3, $post->fresh()->views_count);
    }

    public function test_blog_seo_page_titles_are_unique_for_same_place_season(): void
    {
        $a = BlogPost::query()->create([
            'max_message_id' => 'mid-title-a',
            'max_url' => 'https://max.ru/look4travel/title-a',
            'text' => "НОВЫЙ ГОД НА О.ХАЙНАНЬ воздух + 38\nПрямой рейс до Хайкоу",
            'posted_at' => now()->setDate(2026, 12, 9)->setTime(10, 0),
            'is_published' => true,
        ]);
        $b = BlogPost::query()->create([
            'max_message_id' => 'mid-title-b',
            'max_url' => 'https://max.ru/look4travel/title-b',
            'text' => "НОВЫЙ ГОД НА О.ХАЙНАНЬ воздух + 38\nКомбинированные туры и просто отдых",
            'posted_at' => now()->setDate(2026, 12, 9)->setTime(14, 0),
            'is_published' => true,
        ]);

        $titleA = $a->seoPageTitle();
        $titleB = $b->seoPageTitle();

        $this->assertNotSame($titleA, $titleB);
        $this->assertStringContainsString('Хайнань', $titleA);
        $this->assertStringContainsString('блог Look4travel', $titleA);
        $this->assertStringNotContainsString('почему ехать в', $titleA);
        $this->assertDoesNotMatchRegularExpression('/[🎅⚡️]/u', $titleA);
    }

    public function test_blog_show_page_has_split_layout_and_seo_text(): void
    {
        BlogPost::query()->create([
            'max_message_id' => 'mid-related',
            'max_url' => 'https://max.ru/look4travel/related',
            'text' => "Связанный пост про Паттайя\nЕщё одна заметка про курорт.",
            'photos' => ['https://example.com/related.jpg'],
            'posted_at' => now()->subDay(),
            'is_published' => true,
        ]);

        $post = BlogPost::query()->create([
            'max_message_id' => 'mid-show',
            'max_url' => 'https://max.ru/look4travel/show',
            'text' => "Таиланд Паттайя\nПодборка отелей у моря для отдыха.",
            'photos' => ['https://example.com/show.jpg'],
            'video_url' => '/storage/blog/max/demo.mp4',
            'video_poster' => '/storage/blog/max/demo.webp',
            'posted_at' => now(),
            'is_published' => true,
            'views_count' => 1,
        ]);

        $this->get(route('blog.show', $post))
            ->assertOk()
            ->assertSee('Таиланд Паттайя', false)
            ->assertSee('blog-show-grid', false)
            ->assertSee('blog-seo-infographic', false)
            ->assertSee('Паттайя', false)
            ->assertSee('Юлия Маркова', false)
            ->assertSee('Пост я создала для того, чтобы', false)
            ->assertSee('Если есть желание посетить', false)
            ->assertSee('Почему ехать сейчас', false)
            ->assertSee('Праздники и события', false)
            ->assertSee('Что посетить', false)
            ->assertSee('Кому подходит', false)
            ->assertSee('На что смотреть', false)
            ->assertSee('blog-seo-visit-trigger', false)
            ->assertSee('blog-visit-modal', false)
            ->assertSee('TouristAttraction', false)
            ->assertSee('ItemList', false)
            ->assertSee('/images/team/markova-yulia.jpg', false)
            ->assertSee('Look4travel', false)
            ->assertSee('/storage/blog/max/demo.mp4', false)
            ->assertSee('К блогу', false)
            ->assertSee('BlogPosting', false)
            ->assertSee('VideoObject', false)
            ->assertSee('FAQPage', false)
            ->assertSee('BreadcrumbList', false)
            ->assertSee('article:published_time', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('/blog/'.$post->id, false)
            ->assertSee('/thailand-pattaya', false)
            ->assertSee('/poleznye-ssylki/thailand', false)
            ->assertSee('Похожие заметки', false)
            ->assertSee('Связанный пост про Паттайя', false);

        $this->assertSame(2, $post->fresh()->views_count);
    }
}
