<?php

return [
    /*
    | Canonical site host used in sitemap/OG when APP_URL is still an IP.
    | Prefer setting APP_URL=https://look4travel.ru after TLS is live.
    */
    'canonical_host' => env('SEO_CANONICAL_HOST', 'look4travel.ru'),

    /*
    | When true (or when APP_URL is https://), HTTP requests are redirected to HTTPS.
    | Keep false until a valid certificate is installed for look4travel.ru.
    */
    'force_https' => filter_var(env('SEO_FORCE_HTTPS', false), FILTER_VALIDATE_BOOL),

    /*
    | Hosts that must stay out of search indexes. Production look4travel.ru is not listed.
    */
    'noindex_hosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('SEO_NOINDEX_HOSTS', 'dev.look4travel.ru')),
    ))),

    /*
    | Paste verification codes from Google Search Console / Yandex Webmaster.
    | Leave empty until the property is added in the console.
    */
    'google_site_verification' => env('SEO_GOOGLE_SITE_VERIFICATION'),
    'yandex_verification' => env('SEO_YANDEX_VERIFICATION'),

    /*
    | Optional AggregateRating for /otzyvy (fill after checking Proofwall / reviews).
    */
    'reviews' => [
        'rating_value' => env('SEO_REVIEWS_RATING_VALUE'),
        'review_count' => env('SEO_REVIEWS_COUNT'),
        'best_rating' => 5,
    ],

    'defaults' => [
        'title' => 'Look4travel — туры и круизы из России',
        'description' => 'Подбор туров и круизов онлайн: Китай, Египет, Вьетнам, Таиланд, Мальдивы и Россия. Актуальные даты, цены «от» и заявка менеджеру Look4travel.',
        'image' => '/images/logo.png',
        'locale' => 'ru_RU',
        'site_name' => 'Look4travel',
        'twitter' => '@look4travel',
    ],

    'organization' => [
        'name' => 'Look4travel',
        'legal_name' => 'Look4travel',
        'url' => null, // filled at runtime from Seo::baseUrl()
        'logo' => '/images/logo.png',
        'email' => 'order@look4travel.ru',
        'telephone' => '+7-916-551-83-49',
        'same_as' => [
            'https://t.me/look4travel',
            'https://vk.ru/look4travel',
            'https://max.ru/id9723099365_biz',
        ],
        'address' => [
            'addressCountry' => 'RU',
            'addressLocality' => 'Москва',
        ],
        'area_served' => 'RU',
        'price_range' => '₽₽',
    ],

    'page_descriptions' => [
        'kitaj' => 'Туры в Китай из Москвы: маршруты, даты заездов, цены «от» и подбор под ваш бюджет. Экскурсионные программы и популярные направления Look4travel.',
        'egypt' => 'Туры в Египет: отели у моря, бухты без ветра, аквапарки и рифы. Подбор отдыха и актуальные предложения Look4travel.',
        'vietnam' => 'Туры во Вьетнам: Нячанг, Дананг, Фукуок. Рекомендованные отели и маршруты от Look4travel.',
        'thailand' => 'Туры в Таиланд: Паттайя, Пхукет и пляжный отдых. Подбор отелей и туров Look4travel.',
        'maldives' => 'Туры на Мальдивы: отели с рифом, люкс и молодёжный отдых. Подбор островов и цен от Look4travel.',
        'tanzania' => 'Туры на Занзибар: пляжи, Стоун-Таун и комби с сафари. Подбор отдыха Look4travel.',
        'indonesia' => 'Туры на Бали: Убуд, Семиньяк, Нуса-Дуа. Храмы, океан и подбор отелей Look4travel.',
        'sri-lanka' => 'Туры на Шри-Ланку: пляжи, чайные плантации и храмы. Подбор маршрута Look4travel.',
        'seychelles' => 'Туры на Сейшелы: Маэ, Праслен, Ла-Диг. Лагуны, гранитные пляжи и подбор отелей Look4travel.',
        'mauritius' => 'Туры на Маврикий: Grand Baie, Flic en Flac, Le Morne. Лагуны, природа и подбор отелей Look4travel.',
        'qatar' => 'Туры в Катар: Доха, Corniche, Souq Waqif и пустыня. City-break и подбор отелей Look4travel.',
        'turkey' => 'Туры в Турцию из Москвы: Анталья, Кемер, Белек, Сиде. All inclusive, когда ехать и подбор отеля под бюджет с Look4travel.',
        'russian' => 'Туры по России: подбор маршрутов, дат и бюджета. Актуальные предложения Look4travel.',
        'avia' => 'Авиабилеты онлайн: поиск перелётов и помощь с выбором рейса от Look4travel.',
        'hotels' => 'Отели по направлениям Look4travel: подбор размещения под даты и бюджет.',
        'landingcruise' => 'Морские и речные круизы, включая Китай, Нил, маршруты без визы и русские группы: даты, цены и заявка менеджеру Look4travel.',
        'blog' => 'Блог Look4travel: живые заметки о турах, курортах и круизах — Паттайя, Египет, Хайнань, Мальдивы и другие направления. Советы, когда ехать и что посмотреть.',
        'stati' => 'Статьи Look4travel о турах и курортах: Турция, Вьетнам, Таиланд и Египет — курорты, сезон, въезд, цены и практические гиды Юлии Марковой.',
        'contakt' => 'Контакты Look4travel: телефон, почта и заявка на подбор тура.',
        'about' => 'О компании Look4travel: подбираем туры и круизы онлайн под ваши даты и бюджет.',
        'otzyvy' => 'Отзывы клиентов Look4travel о турах и круизах.',
        'kakoplatit' => 'Как оплатить тур или круиз в Look4travel: способы оплаты и безопасная сделка.',
        'action' => 'Акции и спецпредложения Look4travel на туры и круизы.',
        'gift' => 'Подарочный сертификат Look4travel: выберите номинал, оформите заказ или оплату. Получатель сам выберет тур.',
        'koncerty-i-shou' => 'Концерты, шоу, Формула-1 и матчи за рубежом: билеты, даты, схемы зала и цены. Подбор и оформление с Look4travel.',
        'egypt-adults' => 'Отели 18+ в Египте: спокойный отдых без шума детей. Подбор отелей Look4travel.',
        'egypt-aquapark' => 'Отели Египта с подогреваемым аквапарком: отдых с детьми и актуальные цены Look4travel.',
        'egypt-calm-bay' => 'Отели Египта в бухтах без ветра: тихий пляж и комфортный заход в море. Подбор Look4travel.',
        'egypt-reef' => 'Отели Египта с красивым рифом: снорклинг и море рядом. Рекомендации Look4travel.',
        'egypt-youth' => 'Отели для молодежи в Египте: анимация, вечеринки и пляж. Подбор Look4travel.',
        'egypt-insta' => 'Инстаграммные отели Египта: фотогеничные бассейны и дизайн. Подбор Look4travel.',
        'vietnam-nhatrang' => 'Нячанг: отели, проверенные менеджерами Look4travel. Пляж, цены и даты.',
        'vietnam-danang' => 'Дананг: отели, проверенные лично. Подбор отдыха во Вьетнаме от Look4travel.',
        'vietnam-phuquoc' => 'Фукуок: рекомендованные отели и пляжный отдых. Подбор Look4travel.',
        'thailand-pattaya' => 'Паттайя: рекомендуемые отели и пляжный отдых в Таиланде от Look4travel.',
        'thailand-phuket-beach' => 'Пхукет: отели со своим пляжем. Подбор и цены от Look4travel.',
        'thailand-phuket-insta' => 'Пхукет: инстаграмные отели с красивыми видами. Подбор Look4travel.',
        'maldives-home-reef' => 'Мальдивы: отели с домашним рифом. Снорклинг и отдых от Look4travel.',
        'maldives-youth' => 'Мальдивы для молодежи: современные отели и активный отдых. Подбор Look4travel.',
        'maldives-luxury' => 'Мальдивы люкс: премиальные отели и виллы. Подбор Look4travel.',
        'hotels' => 'Отели по направлениям Look4travel: Египет, Вьетнам, Таиланд, Мальдивы и другие.',
        'requisite' => 'Реквизиты Look4travel для оплаты туров и сертификатов.',
        'politika-konfidentsialnosti' => 'Политика конфиденциальности Look4travel: как мы обрабатываем персональные данные.',
        'contract-offer' => 'Договор оферты Look4travel на туристические услуги.',
        'oplata-kartoy' => 'Оплата картой за рубежом с Look4travel: удобный способ платить в поездке.',
        'svyaz' => 'Связь за рубежом: eSIM и интернет в поездке с рекомендациями Look4travel.',
        'poleznye-ssylki' => 'Полезные ссылки Look4travel для путешественников: памятка, проверка паспорта, связь, оплата и гиды по въезду в страны.',
        'poleznye-ssylki/pamyatka' => 'Памятка туриста Look4travel: риски до покупки тура, чеклист перед вылетом и проверка ограничения на выезд.',
        'poleznye-ssylki/proverka-pasporta' => 'Калькулятор срока загранпаспорта для туристов РФ: страна, дата вылета, число ночей и минимальная дата действия паспорта. Бесплатно, со ссылкой на гид въезда.',
        'poleznye-ssylki/proverka-pasporta/kitaj' => 'Проверка срока загранпаспорта для поездки в Китай: паспорт на весь срок пребывания и запас, который часто просят авиакомпании.',
        'poleznye-ssylki/proverka-pasporta/vietnam' => 'Проверка срока загранпаспорта для поездки во Вьетнам: не менее 6 месяцев с даты въезда, даты тура и ссылка на гид въезда.',
        'poleznye-ssylki/proverka-pasporta/thailand' => 'Проверка срока загранпаспорта для поездки в Таиланд: не менее 6 месяцев с даты въезда и свободная страница для штампа.',
        'poleznye-ssylki/proverka-pasporta/maldives' => 'Проверка срока загранпаспорта для поездки на Мальдивы: обычно не менее 6 месяцев на момент въезда.',
        'poleznye-ssylki/proverka-pasporta/egypt' => 'Проверка срока загранпаспорта для поездки в Египет: не менее 6 месяцев с даты прибытия.',
        'poleznye-ssylki/proverka-pasporta/turkey' => 'Проверка срока загранпаспорта для поездки в Турцию: ориентир около 120 дней на дату въезда и рекомендуемый запас 6 месяцев.',
        'poleznye-ssylki/proverka-pasporta/uae' => 'Проверка срока загранпаспорта для поездки в ОАЭ: обычно не менее 6 месяцев с даты въезда.',
        'poleznye-ssylki/proverka-pasporta/sri-lanka' => 'Проверка срока загранпаспорта для поездки на Шри-Ланку: не менее 6 месяцев с даты прибытия.',
        'poleznye-ssylki/proverka-pasporta/tanzania' => 'Проверка срока загранпаспорта для поездки в Танзанию: не менее 6 месяцев с даты прибытия и чистая страница.',
        'poleznye-ssylki/proverka-pasporta/indonesia' => 'Проверка срока загранпаспорта для поездки в Индонезию: не менее 6 месяцев с даты прибытия.',
        'poleznye-ssylki/proverka-pasporta/seychelles' => 'Проверка срока загранпаспорта для поездки на Сейшелы: паспорт действует до возвращения, авиакомпании часто просят запас.',
        'poleznye-ssylki/proverka-pasporta/mauritius' => 'Проверка срока загранпаспорта для поездки на Маврикий: часто нужен запас 6 месяцев после даты выезда.',
        'poleznye-ssylki/proverka-pasporta/qatar' => 'Проверка срока загранпаспорта для поездки в Катар: не менее 6 месяцев, свой паспорт у каждого путешественника.',
        'poleznye-ssylki/kitaj' => 'Въезд в Китай для граждан РФ: безвиз, паспорт, таможня, климат и официальные ссылки.',
        'poleznye-ssylki/vietnam' => 'Въезд во Вьетнам для граждан РФ: безвиз, e‑visa, паспорт, таможня и климат.',
        'poleznye-ssylki/thailand' => 'Въезд в Таиланд для граждан РФ: безвиз, TDAC, паспорт, таможня и климат.',
        'poleznye-ssylki/maldives' => 'Въезд на Мальдивы для граждан РФ: безвиз, декларация, паспорт, таможня и климат.',
        'poleznye-ssylki/egypt' => 'Въезд в Египет для граждан РФ: e‑Visa, Sinai stamp, паспорт, таможня и климат.',
        'poleznye-ssylki/turkey' => 'Въезд в Турцию для граждан РФ: безвиз, лимит 90/180, паспорт, таможня и климат.',
        'poleznye-ssylki/uae' => 'Въезд в ОАЭ для граждан РФ: безвиз, паспорт, таможня, климат и официальные ссылки.',
        'poleznye-ssylki/sri-lanka' => 'Въезд на Шри-Ланку для граждан РФ: бесплатная ETA, паспорт, таможня, климат и официальные ссылки.',
        'poleznye-ssylki/tanzania' => 'Въезд в Танзанию для граждан РФ: eVisa и VOA, Занзибар, паспорт, таможня, климат и официальные ссылки.',
        'poleznye-ssylki/indonesia' => 'Въезд в Индонезию для граждан РФ: безвиз и e‑VOA, Бали, декларация, сбор, паспорт, таможня и климат.',
        'poleznye-ssylki/seychelles' => 'Въезд на Сейшелы для граждан РФ: безвиз, Travel Authorisation, паспорт, таможня, климат и официальные ссылки.',
        'poleznye-ssylki/mauritius' => 'Въезд на Маврикий для граждан РФ: безвиз, паспорт, бронь, таможня, климат и официальные ссылки.',
        'poleznye-ssylki/qatar' => 'Въезд в Катар для граждан РФ: visa on arrival, паспорт, страховка, таможня, климат и официальные ссылки.',
    ],

    /*
    | HTTPS launch checklist (also: php artisan seo:https-checklist)
    */
    'https_checklist' => [
        'Выпустить сертификат для look4travel.ru и www (certbot/Let’s Encrypt или панель хостинга).',
        'Открыть TCP 443 в firewall / security group.',
        'Добавить Apache/Nginx vhost :443 с SSLCertificateFile/Key и DocumentRoot на site_new/public.',
        'Включить редирект HTTP -> HTTPS на уровне веб-сервера (или SEO_FORCE_HTTPS=true).',
        'Прописать APP_URL=https://look4travel.ru и SEO_CANONICAL_HOST=look4travel.ru в .env.',
        'php artisan config:clear && php artisan view:clear',
        'Проверить https://look4travel.ru/, /sitemap.xml, /robots.txt, каноникал в <head>.',
        'В Яндекс.Вебмастер и Google Search Console добавить HTTPS-ресурс и отправить sitemap.',
        'После стабильного HTTPS можно включить HSTS (веб-сервер) на 1–6 месяцев.',
    ],
];
