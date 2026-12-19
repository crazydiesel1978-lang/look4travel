<?php

namespace Database\Seeders;

use App\Models\ActionMedia;
use App\Models\Banner;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PaymentType;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@look4travel.ru'],
            [
                'name' => 'Администратор',
                'password' => 'Look4travel2026',
            ],
        );

        $bannerPath = null;
        $defaultBanner = public_path('images/banner-default.jpg');

        if (is_file($defaultBanner)) {
            Storage::disk('public')->put('banners/default.jpg', file_get_contents($defaultBanner));
            $bannerPath = 'banners/default.jpg';
        }

        SiteSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'phone' => '+7 916 551 83 49',
                'email' => 'order@look4travel.ru',
                'address' => null,
                'footer_text' => '<p>Подбираем туры онлайн. Даты, направление и бюджет — в форме поиска на главной.</p>',
                'copyright' => '© '.date('Y').' Look4travel',
            ],
        );

        $header = [
            ['label' => 'Туры по всему миру', 'url' => '/', 'sort_order' => 1],
            ['label' => 'Туры по России', 'url' => '/russian', 'sort_order' => 2],
            ['label' => 'Круизы', 'url' => '/landingcruise', 'sort_order' => 3],
            ['label' => 'Блог', 'url' => '/blog', 'sort_order' => 4],
            ['label' => 'Статьи', 'url' => '/stati', 'sort_order' => 5],
            ['label' => 'Авиабилеты', 'url' => '/avia', 'sort_order' => 6],
            ['label' => 'Отели', 'url' => '/hotels', 'sort_order' => 7],
            ['label' => 'Сертификаты', 'url' => '/gift', 'sort_order' => 8],
            ['label' => 'Концерты и шоу', 'url' => '/koncerty-i-shou', 'sort_order' => 9],
            ['label' => 'Акции', 'url' => '/action', 'sort_order' => 10],
            ['label' => 'Отзывы', 'url' => '/otzyvy', 'sort_order' => 11],
            ['label' => 'Полезные ссылки', 'url' => '/poleznye-ssylki', 'sort_order' => 12],
        ];

        $footer = [
            ['group_label' => 'Компания', 'label' => 'О нас', 'url' => '/about', 'sort_order' => 1],
            ['group_label' => 'Компания', 'label' => 'Контакты', 'url' => '/contakt', 'sort_order' => 2],
            ['group_label' => 'Компания', 'label' => 'Реквизиты', 'url' => '/requisite', 'sort_order' => 3],
            ['group_label' => 'Помощь', 'label' => 'Как оплатить', 'url' => '/kakoplatit', 'sort_order' => 4],
            ['group_label' => 'Помощь', 'label' => 'Политика конфиденциальности', 'url' => '/politika-konfidentsialnosti', 'sort_order' => 5],
            ['group_label' => 'Помощь', 'label' => 'Договор оферты', 'url' => '/contract-offer', 'sort_order' => 6],
            ['group_label' => 'Полезные ссылки', 'label' => 'Статьи', 'url' => '/stati', 'sort_order' => 7],
            ['group_label' => 'Полезные ссылки', 'label' => 'Связь', 'url' => '/svyaz', 'sort_order' => 8],
            ['group_label' => 'Полезные ссылки', 'label' => 'Оплата картой', 'url' => '/oplata-kartoy', 'sort_order' => 9],
        ];

        foreach ($header as $item) {
            MenuItem::query()->updateOrCreate(
                ['location' => 'header', 'url' => $item['url']],
                [...$item, 'group_label' => null, 'is_active' => true, 'open_in_new_tab' => false],
            );
        }

        MenuItem::query()
            ->where('location', 'header')
            ->whereNotIn('url', array_column($header, 'url'))
            ->delete();

        foreach ($footer as $item) {
            MenuItem::query()->updateOrCreate(
                ['location' => 'footer', 'url' => $item['url']],
                [...$item, 'is_active' => true, 'open_in_new_tab' => false],
            );
        }

        MenuItem::query()
            ->where('location', 'footer')
            ->whereNotIn('url', array_column($footer, 'url'))
            ->delete();

        Banner::query()->updateOrCreate(
            ['title' => 'Ищем туры'],
            [
                'eyebrow' => 'Look4travel',
                'subtitle' => 'Выберите направление, даты и количество гостей.',
                'image_path' => $bannerPath,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        if (is_file(storage_path('app/public/banners/maldives-beach.webp'))) {
            Banner::query()->updateOrCreate(
                ['title' => 'Песок и пальмы'],
                [
                    'eyebrow' => 'Мальдивы',
                    'subtitle' => 'Белый берег, бирюзовая лагуна и тень пальм.',
                    'image_path' => 'banners/maldives-beach.webp',
                    'gallery' => ['banners/maldives-aerial.webp', 'banners/maldives-lagoon.webp'],
                    'is_active' => true,
                    'sort_order' => 2,
                ],
            );
        }

        if (is_file(storage_path('app/public/banners/telegram.webp'))) {
            Banner::query()->updateOrCreate(
                ['title' => 'Наш Telegram'],
                [
                    'eyebrow' => 'Канал',
                    'subtitle' => 'Горящие туры и новости — раньше, чем на сайте.',
                    'image_path' => 'banners/telegram.webp',
                    'link_label' => 'Открыть канал',
                    'link_url' => 'https://t.me/look4travel',
                    'is_active' => true,
                    'sort_order' => 3,
                ],
            );
        }

        $pages = [
            'about' => 'О нас',
            'russian' => 'Туры по России',
            'landingcruise' => 'Круизы',
            'avia' => 'Авиабилеты',
            'hotels' => 'Отели',
            'gift' => 'Подарочные сертификаты',
            'koncerty-i-shou' => 'Концерты и шоу',
            'kakoplatit' => 'Как оплатить',
            'contakt' => 'Контакты',
            'action' => 'Акции',
            'otzyvy' => 'Отзывы',
            'requisite' => 'Реквизиты',
            'politika-konfidentsialnosti' => 'Политика конфиденциальности',
            'contract-offer' => 'Договор оферты',
            'vietnam' => 'Вьетнам',
            'vietnam-phuquoc' => 'Фукуок — рекомендованные отели',
            'vietnam-danang' => 'Дананг — отели, проверенные лично',
            'vietnam-nhatrang' => 'Нячанг — выбор наших менеджеров',
            'maldives' => 'Мальдивы',
            'maldives-home-reef' => 'Отели с домашним рифом',
            'maldives-youth' => 'Отели для молодежи',
            'maldives-luxury' => 'Отели класса люкс',
            'thailand' => 'Таиланд',
            'thailand-pattaya' => 'Паттайя — рекомендуемые отели',
            'thailand-phuket-insta' => 'Пхукет — инстаграмные отели',
            'thailand-phuket-beach' => 'Пхукет — отели со своим пляжем',
            'kitaj' => 'Китай',
            'egypt' => 'Египет',
            'egypt-calm-bay' => 'Отели с бухтами без ветра',
            'egypt-aquapark' => 'Подогреваемый аквапарк',
            'egypt-reef' => 'Красивый риф',
            'egypt-youth' => 'Для молодежи',
            'egypt-insta' => 'Инстаграммные отели',
            'egypt-adults' => 'Для взрослых 18+',
            'tanzania' => 'Занзибар',
            'indonesia' => 'Бали',
            'sri-lanka' => 'Шри-Ланка',
            'seychelles' => 'Сейшелы',
            'mauritius' => 'Маврикий',
            'qatar' => 'Катар',
            'turkey' => 'Турция',
            'poleznye-ssylki' => 'Полезные ссылки',
            'svyaz' => 'Связь',
            'oplata-kartoy' => 'Оплата картой',
            'cabinet' => 'Кабинет',
        ];

        foreach ($pages as $slug => $title) {
            Page::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'body' => '<p>'.$title.'</p>',
                    'is_published' => true,
                ],
            );
        }

        Page::query()->updateOrCreate(
            ['slug' => 'koncerty-i-shou'],
            [
                'title' => 'Концерты и шоу',
                'body' => '<p>Подбираем билеты на концерты и шоу в России и за рубежом: афиша, лучшие места и сопровождение менеджера.</p><p>Напишите, какое событие вас интересует — даты, город, количество билетов. Мы предложим варианты и оформим покупку.</p><p>Связь: +7 916 551-83-49 · order@look4travel.ru</p>',
                'is_published' => true,
            ],
        );

        $this->seedActionMedia();
        $this->call(ArticleSeeder::class);
    }

    private function seedActionMedia(): void
    {
        $sort = 1;

        foreach (glob(public_path('images/action/clients/*.{jpg,jpeg,png,webp}'), GLOB_BRACE) ?: [] as $file) {
            $name = basename($file);
            $target = 'action/photos/'.$name;

            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents($file));
            }

            ActionMedia::query()->updateOrCreate(
                ['path' => $target],
                [
                    'type' => ActionMedia::TYPE_PHOTO,
                    'title' => null,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ],
            );
        }

        $sort = 1;

        foreach (glob(public_path('videos/action/*.mp4')) ?: [] as $file) {
            $name = basename($file);
            $target = 'action/videos/'.$name;

            if (! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, file_get_contents($file));
            }

            ActionMedia::query()->updateOrCreate(
                ['path' => $target],
                [
                    'type' => ActionMedia::TYPE_VIDEO,
                    'title' => null,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ],
            );
        }

        foreach ([
            ['Оплата от туриста', ['турист', 'оплата тура', 'предоплата тура', 'за тур']],
            ['Оплата туроператору', ['туроператор', 'тур.оператор', 'оплата туроператору']],
            ['Комиссия банка', ['комиссия', 'плата за обслуживание', 'комиссия за перевод', 'осуществление переводов', 'сбп']],
            ['Аренда / офис', ['аренда', 'офис', 'арендная плата']],
            ['Реклама', ['реклама', 'яндекс', 'google ads', 'директ', 'таргет']],
            ['Зарплата / премия', ['зарплат', 'преми', 'з/п', 'заработн']],
            ['Прочее', []],
        ] as $index => [$name, $keywords]) {
            PaymentType::query()->updateOrCreate(
                ['slug' => Str::slug($name, '-')],
                [
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                    'keywords' => $keywords,
                ],
            );
        }
    }
}
