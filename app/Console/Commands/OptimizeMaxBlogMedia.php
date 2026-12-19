<?php

namespace App\Console\Commands;

use App\Models\BlogPost;
use App\Services\Max\MaxMediaOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class OptimizeMaxBlogMedia extends Command
{
    protected $signature = 'blog:optimize-max-media
                            {--dry-run : Only report sizes without rewriting files}
                            {--limit=0 : Process at most N files (0 = all)}';

    protected $description = 'Compress MAX blog photos/videos under storage/app/public/blog/max and fix post URLs';

    public function handle(MaxMediaOptimizer $optimizer): int
    {
        $directory = 'blog/max';
        $files = collect(Storage::disk('public')->files($directory))
            ->filter(fn (string $path) => (bool) preg_match('/\.(jpe?g|png|webp|gif|mp4|mov|webm|m4v)$/i', $path))
            ->values();

        $limit = max(0, (int) $this->option('limit'));
        if ($limit > 0) {
            $files = $files->take($limit);
        }

        if ($files->isEmpty()) {
            $this->info('Нет файлов для оптимизации.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $processed = 0;
        $saved = 0;
        $errors = 0;
        $urlMap = [];

        $this->info(($dryRun ? '[dry-run] ' : '').'Файлов: '.$files->count());
        $bar = $this->output->createProgressBar($files->count());
        $bar->start();

        foreach ($files as $path) {
            $before = Storage::disk('public')->size($path) ?: 0;

            if ($dryRun) {
                $processed++;
                $bar->advance();

                continue;
            }

            try {
                $result = $optimizer->optimize($path);
                if ($result === null) {
                    $bar->advance();

                    continue;
                }

                $after = Storage::disk('public')->exists($result)
                    ? (Storage::disk('public')->size($result) ?: 0)
                    : 0;

                $processed++;
                if ($after < $before) {
                    $saved += ($before - $after);
                }

                $oldUrl = $optimizer->publicUrl($path);
                $newUrl = $optimizer->publicUrl($result);
                if ($oldUrl !== $newUrl) {
                    $urlMap[$oldUrl] = $newUrl;
                }
            } catch (\Throwable $exception) {
                $errors++;
                $this->newLine();
                $this->warn($path.': '.$exception->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        if (! $dryRun && $urlMap !== []) {
            $updatedPosts = $this->rewritePostUrls($urlMap);
            $this->info('Обновлено постов: '.$updatedPosts);
        }

        $this->info(sprintf(
            'Готово: processed=%d, saved=%s, errors=%d',
            $processed,
            $this->formatBytes($saved),
            $errors,
        ));

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  array<string, string>  $urlMap
     */
    private function rewritePostUrls(array $urlMap): int
    {
        $updated = 0;

        BlogPost::query()->orderBy('id')->chunkById(100, function ($posts) use ($urlMap, &$updated): void {
            foreach ($posts as $post) {
                $dirty = false;

                $photos = $post->photos();
                $newPhotos = array_map(fn (string $url) => $urlMap[$url] ?? $url, $photos);
                if ($newPhotos !== $photos) {
                    $post->photos = $newPhotos !== [] ? array_values($newPhotos) : null;
                    $dirty = true;
                }

                if (filled($post->video_url) && isset($urlMap[$post->video_url])) {
                    $post->video_url = $urlMap[$post->video_url];
                    $dirty = true;
                }

                if (filled($post->video_poster) && isset($urlMap[$post->video_poster])) {
                    $post->video_poster = $urlMap[$post->video_poster];
                    $dirty = true;
                }

                if ($dirty) {
                    $post->save();
                    $updated++;
                }
            }
        });

        return $updated;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / (1024 * 1024), 1).' MB';
    }
}
