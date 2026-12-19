<?php

namespace App\Console\Commands;

use App\Support\Seo;
use Illuminate\Console\Command;

class SeoHttpsChecklist extends Command
{
    protected $signature = 'seo:https-checklist';

    protected $description = 'Показывает чеклист запуска HTTPS для Look4travel SEO';

    public function handle(): int
    {
        $this->info('HTTPS checklist — Look4travel');
        $this->line('APP_URL='.(string) config('app.url'));
        $this->line('SEO baseUrl='.Seo::baseUrl());
        $this->line('force_https='.(Seo::forceHttps() ? 'true' : 'false'));
        $this->newLine();

        foreach (array_values(config('seo.https_checklist', [])) as $index => $step) {
            $this->line(($index + 1).'. '.$step);
        }

        return self::SUCCESS;
    }
}
