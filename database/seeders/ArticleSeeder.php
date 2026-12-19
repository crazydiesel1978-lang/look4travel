<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Support\ArticleMarkdown;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $directory = resource_path('content/articles');
        if (! is_dir($directory)) {
            return;
        }

        foreach (ArticleMarkdown::loadDirectory($directory) as $payload) {
            Article::query()->updateOrCreate(
                ['slug' => $payload['slug']],
                $payload,
            );
        }
    }
}
