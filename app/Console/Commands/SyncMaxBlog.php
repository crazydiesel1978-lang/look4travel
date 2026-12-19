<?php

namespace App\Console\Commands;

use App\Services\Max\MaxBlogSync;
use App\Services\Max\MaxException;
use Illuminate\Console\Command;

class SyncMaxBlog extends Command
{
    protected $signature = 'blog:sync-max {--pages=3 : Сколько страниц сообщений запросить}';

    protected $description = 'Синхронизирует посты блога из канала MAX';

    public function handle(MaxBlogSync $sync): int
    {
        try {
            $result = $sync->syncFromApi(max(1, (int) $this->option('pages')));
        } catch (MaxException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Синхронизация MAX: '.$result['imported'].' сохранено, '.$result['skipped'].' пропущено.');

        return self::SUCCESS;
    }
}
