<?php

namespace App\Providers;

use App\Models\MenuItem;
use App\Models\SiteSetting;
use App\Services\Mail\MailSettings;
use App\Support\ApplyPendingMigrations;
use App\Support\SyncMarkdownArticles;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(ApplyPendingMigrations $migrations, SyncMarkdownArticles $articles): void
    {
        $migrations->handle();
        $articles->handle();

        $this->applyMailSettings();

        View::composer('layouts.site', function ($view): void {
            $view->with([
                'settings' => SiteSetting::current(),
                'headerMenu' => MenuItem::query()->activeLocation('header')->get(),
                'footerMenu' => MenuItem::query()->activeLocation('footer')->get(),
            ]);
        });
    }

    private function applyMailSettings(): void
    {
        try {
            if (! Schema::hasTable('site_settings') || ! Schema::hasColumn('site_settings', 'mail_host')) {
                return;
            }

            app(MailSettings::class)->apply();
        } catch (Throwable) {
            // Ignore during early boot / migrate.
        }
    }
}
