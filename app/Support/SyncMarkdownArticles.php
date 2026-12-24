<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SyncMarkdownArticles
{
    private static bool $running = false;

    public function handle(): void
    {
        if (self::$running) {
            return;
        }

        self::$running = true;

        try {
            if (! $this->tableReady()) {
                return;
            }

            $this->sync();
        } catch (Throwable $exception) {
            if (! $this->tableReady()) {
                return;
            }

            report($exception);

            throw $exception;
        } finally {
            self::$running = false;
        }
    }

    public function sync(): void
    {
        if (! $this->tableReady()) {
            return;
        }

        $fingerprint = $this->fingerprint();
        if ($fingerprint === null || $this->alreadySynced($fingerprint)) {
            return;
        }

        $this->withLock(function () use ($fingerprint): void {
            if ($this->alreadySynced($fingerprint)) {
                return;
            }

            foreach (ArticleMarkdown::loadDirectory($this->directory()) as $payload) {
                Article::query()->updateOrCreate(
                    ['slug' => $payload['slug']],
                    $payload,
                );
            }

            Cache::forever($this->cacheKey(), $fingerprint);
        });
    }

    public function fingerprint(): ?string
    {
        $directory = $this->directory();
        if (! is_dir($directory)) {
            return null;
        }

        $files = glob(rtrim($directory, '/').'/*.md') ?: [];
        sort($files);

        $parts = [];
        foreach ($files as $file) {
            $parts[] = basename($file).'|'.(string) filemtime($file).'|'.(string) filesize($file);
        }

        return hash('sha256', implode("\n", $parts));
    }

    private function alreadySynced(string $fingerprint): bool
    {
        try {
            if (Cache::get($this->cacheKey()) !== $fingerprint) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        $slugs = array_column(ArticleMarkdown::loadDirectory($this->directory()), 'slug');
        if ($slugs === []) {
            return true;
        }

        return Article::query()->whereIn('slug', $slugs)->count() === count($slugs);
    }

    private function withLock(callable $callback): void
    {
        try {
            Cache::lock('articles.markdown_sync', 180)->block(60, $callback);
        } catch (Throwable) {
            $callback();
        }
    }

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('articles');
        } catch (Throwable) {
            return false;
        }
    }

    private function directory(): string
    {
        return resource_path('content/articles');
    }

    private function cacheKey(): string
    {
        return 'articles.markdown_fingerprint';
    }
}
