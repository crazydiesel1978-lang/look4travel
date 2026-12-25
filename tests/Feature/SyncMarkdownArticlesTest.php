<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncMarkdownArticlesTest extends TestCase
{
    use RefreshDatabase;

    public function test_thailand_articles_appear_after_markdown_files_are_synced(): void
    {
        $this->assertSame(0, Article::query()->count());

        $this->get('/stati?destination=thailand')
            ->assertOk()
            ->assertSee('Статьи про Таиланд')
            ->assertSee('Какой курорт в Таиланде выбрать: Паттайя, Пхукет, Самуи или Краби')
            ->assertSee('/stati/thailand-kurorty-vybor', false)
            ->assertDontSee('Пока нет опубликованных статей.');

        $this->get('/stati/thailand-kurorty-vybor')
            ->assertOk()
            ->assertSee('Какой курорт в Таиланде выбрать: Паттайя, Пхукет, Самуи или Краби');

        $this->assertSame(
            12,
            Article::query()->where('destination', 'thailand')->count(),
        );
        $this->assertTrue(
            Article::query()->where('slug', 'thailand-prakticheskie-sovety')->exists(),
        );

        $this->get('/stati?destination=egypt')
            ->assertOk()
            ->assertSee('Статьи про Египет')
            ->assertSee('Какой курорт в Египте выбрать: Хургада, Шарм-эль-Шейх, Марса-Алам или Эль-Гуна')
            ->assertSee('/stati/egypt-kurorty-vybor', false)
            ->assertDontSee('Пока нет опубликованных статей.');

        $this->assertSame(
            12,
            Article::query()->where('destination', 'egypt')->count(),
        );

        $this->get('/stati/egypt-kurorty-vybor')
            ->assertOk()
            ->assertSee('Какой курорт в Египте выбрать: Хургада, Шарм-эль-Шейх, Марса-Алам или Эль-Гуна')
            ->assertSee('Египет')
            ->assertSee('/egypt', false)
            ->assertSee('/poleznye-ssylki/egypt', false);
    }
}
