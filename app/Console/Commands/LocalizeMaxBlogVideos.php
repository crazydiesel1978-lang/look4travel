<?php

namespace App\Console\Commands;

use App\Services\Max\MaxBlogSync;
use App\Services\Max\MaxException;
use Illuminate\Console\Command;

class LocalizeMaxBlogVideos extends Command
{
    protected $signature = 'blog:localize-max-videos
                            {--limit=6 : Сколько последних видео-постов обработать}
                            {--pages=5 : Сколько страниц MAX API обойти в поиске сообщений}';

    protected $description = 'Скачивает и сжимает видео последних постов блога из канала MAX';

    public function handle(MaxBlogSync $sync): int
    {
        try {
            $result = $sync->localizeRecentVideos(
                limit: max(1, (int) $this->option('limit')),
                pages: max(1, (int) $this->option('pages')),
            );
        } catch (MaxException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Видео: целевых %d, локальных %d, ошибок/пропусков %d, не найдено в API %d.',
            $result['targeted'],
            $result['localized'],
            $result['skipped'],
            $result['missing'],
        ));

        return $result['missing'] > 0 || $result['skipped'] > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
