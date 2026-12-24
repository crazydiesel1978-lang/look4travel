<?php

namespace Tests\Feature;

use App\Services\Tours\TourImporter;
use App\Support\ApplyPendingMigrations;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplyPendingMigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_summary_migration_runs_before_tour_import(): void
    {
        Storage::fake('public');

        Schema::table('tour_days', function (Blueprint $table): void {
            $table->dropColumn('summary');
        });
        DB::table('migrations')
            ->where('migration', '2026_12_24_140014_add_summary_to_tour_days_table')
            ->delete();

        $this->assertFalse(Schema::hasColumn('tour_days', 'summary'));
        $this->assertSame(
            ['2026_12_24_140014_add_summary_to_tour_days_table'],
            app(ApplyPendingMigrations::class)->pendingMigrations(),
        );

        $tourHtml = file_get_contents(dirname(__DIR__).'/Fixtures/itm-avatar-dual-tour.html');
        $canvas = imagecreatetruecolor(640, 400);
        imagefilledrectangle($canvas, 0, 0, 639, 399, imagecolorallocate($canvas, 40, 140, 90));
        ob_start();
        imagejpeg($canvas, null, 90);
        $jpeg = (string) ob_get_clean();

        Http::preventStrayRequests();
        Http::fake(function ($request) use ($tourHtml, $jpeg) {
            if (str_contains($request->url(), '/ai/')) {
                return Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']);
            }

            return Http::response($tourHtml, 200);
        });

        $tour = app(TourImporter::class)->import(
            'https://itmgroup.ru/msk/tours/msk-ot-gor-avatara-do-drevnih-gorodov.html',
        );

        $this->assertTrue(Schema::hasColumn('tour_days', 'summary'));
        $this->assertSame(
            'Вылет в Чунцин рейсом Tianjin Airlines',
            $tour->programVariants()->where('weekday', 2)->first()?->days()->orderBy('sort')->value('summary'),
        );
        $this->assertSame([], app(ApplyPendingMigrations::class)->pendingMigrations());
    }
}
