<?php

namespace Database\Seeders;

use App\Support\SyncMarkdownArticles;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        app(SyncMarkdownArticles::class)->sync();
    }
}
