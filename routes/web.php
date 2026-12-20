<?php

use App\Http\Controllers\Admin\MetrikaTokenController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ConcertController;
use App\Http\Controllers\CountryEntryGuideController;
use App\Http\Controllers\CruiseController;
use App\Http\Controllers\DestinationOrderController;
use App\Http\Controllers\GiftCertificateController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LivePickersController;
use App\Http\Controllers\LlmsTxtController;
use App\Http\Controllers\MaxWebhookController;
use App\Http\Controllers\NotificationOpenController;
use App\Http\Controllers\NotificationUnsubscribeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PassportCheckController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TochkaWebhookController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\TravelMemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/health', HealthController::class)->name('health');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/llms.txt', LlmsTxtController::class)->defaults('section', 'root')->name('llms');
Route::get('/blog/llms.txt', LlmsTxtController::class)->defaults('section', 'blog')->name('llms.blog');
Route::get('/stati/llms.txt', LlmsTxtController::class)->defaults('section', 'stati')->name('llms.articles');
Route::get('/kitaj/llms.txt', LlmsTxtController::class)->defaults('section', 'kitaj')->name('llms.kitaj');
Route::get('/poleznye-ssylki/llms.txt', LlmsTxtController::class)->defaults('section', 'poleznye-ssylki')->name('llms.useful-links');

Route::match(['get', 'post'], '/notifications/unsubscribe', NotificationUnsubscribeController::class)
    ->middleware('throttle:30,1')
    ->name('notifications.unsubscribe');
Route::get('/notifications/o/{token}.gif', NotificationOpenController::class)
    ->middleware('throttle:120,1')
    ->where('token', '[A-Za-z0-9\-]{8,64}')
    ->name('notifications.open');
Route::get('/api/live-pickers', LivePickersController::class)
    ->middleware('throttle:20,1')
    ->name('live-pickers');

Route::middleware('auth')->group(function () {
    Route::get('/admin/metrika-setup', [MetrikaTokenController::class, 'edit'])
        ->name('admin.metrika-setup');
    Route::post('/admin/metrika-setup', [MetrikaTokenController::class, 'update'])
        ->name('admin.metrika-setup.update');
});

Route::get('/tours/{tour:slug}', [TourController::class, 'show'])
    ->where('tour', '[A-Za-z0-9\-]+')
    ->name('tours.show');

Route::post('/tours/{tour:slug}/order', [TourController::class, 'order'])
    ->where('tour', '[A-Za-z0-9\-]+')
    ->middleware('throttle:8,1')
    ->name('tours.order');

Route::get('/landingcruise', [CruiseController::class, 'index'])->name('cruises.index');
Route::get('/landingcruise/akcii', [CruiseController::class, 'promos'])->name('cruises.promos');
Route::get('/landingcruise/{cruise}', [CruiseController::class, 'show'])
    ->whereNumber('cruise')
    ->name('cruises.show');
Route::post('/landingcruise/{cruise}/order', [CruiseController::class, 'order'])
    ->whereNumber('cruise')
    ->middleware('throttle:8,1')
    ->name('cruises.order');

Route::post('/destinations/{destination}/order', DestinationOrderController::class)
    ->where('destination', '[A-Za-z0-9\-]+')
    ->middleware('throttle:8,1')
    ->name('destinations.order');

Route::post('/gift/order', [GiftCertificateController::class, 'order'])
    ->middleware('throttle:8,1')
    ->name('gift.order');
Route::get('/gift/pay/{code}', [GiftCertificateController::class, 'pay'])
    ->where('code', 'L4T-GIFT-[A-Z0-9]+')
    ->name('gift.pay');
Route::get('/gift/pay/{code}/status', [GiftCertificateController::class, 'status'])
    ->where('code', 'L4T-GIFT-[A-Z0-9]+')
    ->middleware('throttle:60,1')
    ->name('gift.pay.status');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post}', [BlogController::class, 'show'])
    ->whereNumber('post')
    ->name('blog.show');
Route::post('/blog/{post}/view', [BlogController::class, 'view'])
    ->whereNumber('post')
    ->middleware('throttle:60,1')
    ->name('blog.view');

Route::get('/stati', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/stati/{article:slug}', [ArticleController::class, 'show'])
    ->where('article', '[A-Za-z0-9\-]+')
    ->name('articles.show');
Route::post('/max/webhook', MaxWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('max.webhook');
Route::post('/tochka/webhook', TochkaWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('tochka.webhook');

Route::redirect('/china', '/kitaj', 301);
Route::redirect('/sertifikat', '/gift', 301);
Route::redirect('/certificate', '/gift', 301);
Route::redirect('/cruise', '/landingcruise', 301);
Route::redirect('/cruises', '/landingcruise', 301);
Route::redirect('/contacts', '/contakt', 301);

Route::get('/koncerty-i-shou', [ConcertController::class, 'index'])->name('concerts.index');
Route::get('/koncerty-i-shou/{slug}', [ConcertController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->name('concerts.show');
Route::post('/koncerty-i-shou/{slug}/order', [ConcertController::class, 'order'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->middleware('throttle:8,1')
    ->name('concerts.order');

Route::get('/poleznye-ssylki/pamyatka', TravelMemoController::class)
    ->name('travel-memo.show');

Route::get('/poleznye-ssylki/proverka-pasporta', [PassportCheckController::class, 'show'])
    ->name('passport-check.show');
Route::get('/poleznye-ssylki/proverka-pasporta/{country}', [PassportCheckController::class, 'show'])
    ->where('country', 'kitaj|vietnam|thailand|maldives|egypt|turkey|uae|sri-lanka|tanzania|indonesia|seychelles|mauritius|qatar')
    ->name('passport-check.country');

// llms.txt registered above with other llms routes; keep country guides after static nested paths.
Route::get('/poleznye-ssylki/{country}', [CountryEntryGuideController::class, 'show'])
    ->where('country', 'kitaj|vietnam|thailand|maldives|egypt|turkey|uae|sri-lanka|tanzania|indonesia|seychelles|mauritius|qatar')
    ->name('country-entry-guides.show');

Route::get('/{page:slug}', [PageController::class, 'show'])
    ->where('page', '[A-Za-z0-9\-]+')
    ->name('pages.show');
