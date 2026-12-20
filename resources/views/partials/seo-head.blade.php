@php
    use App\Support\Seo;

    $seoTitle = trim($__env->yieldContent('title', config('seo.defaults.title')));
    $seoDescription = trim($__env->yieldContent('meta_description', ''));
    if ($seoDescription === '') {
        $pathSlug = trim((string) request()->path(), '/');
        $seoDescription = (string) (Seo::pageDescription($pathSlug) ?: config('seo.defaults.description'));
    }
    $seoDescription = Seo::truncate($seoDescription, 180);

    $googleVerification = trim((string) config('seo.google_site_verification', ''));
    $yandexVerification = trim((string) config('seo.yandex_verification', ''));

    $seoImage = trim($__env->yieldContent('og_image', ''));
    $seoImage = $seoImage !== '' ? Seo::absolute($seoImage) : Seo::defaultImage();

    $seoCanonical = trim($__env->yieldContent('canonical', ''));
    $seoCanonical = $seoCanonical !== '' ? Seo::absolute($seoCanonical) : Seo::canonical();

    $seoType = trim($__env->yieldContent('og_type', 'website')) ?: 'website';
    $siteName = (string) config('seo.defaults.site_name', 'Look4travel');
    $locale = (string) config('seo.defaults.locale', 'ru_RU');

    $org = config('seo.organization', []);
    $orgUrl = Seo::baseUrl().'/';
    $orgLogo = Seo::absolute((string) ($org['logo'] ?? '/images/logo.png'));
    $orgEmail = $settings->email ?: ($org['email'] ?? null);
    $orgPhone = $settings->phone ?: ($org['telephone'] ?? null);
    $orgAddress = filled($settings->address)
        ? ['@type' => 'PostalAddress', 'streetAddress' => $settings->address, 'addressCountry' => 'RU']
        : array_filter([
            '@type' => 'PostalAddress',
            'addressLocality' => $org['address']['addressLocality'] ?? null,
            'addressCountry' => $org['address']['addressCountry'] ?? 'RU',
        ]);

    $organizationSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'TravelAgency',
        '@id' => $orgUrl.'#organization',
        'name' => $org['name'] ?? 'Look4travel',
        'url' => $orgUrl,
        'logo' => [
            '@type' => 'ImageObject',
            'url' => $orgLogo,
        ],
        'image' => $orgLogo,
        'email' => $orgEmail,
        'telephone' => $orgPhone,
        'address' => $orgAddress,
        'areaServed' => $org['area_served'] ?? 'RU',
        'priceRange' => $org['price_range'] ?? null,
        'sameAs' => array_values(array_filter($org['same_as'] ?? [])),
    ], fn ($value) => $value !== null && $value !== '' && $value !== []);

    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => $orgUrl.'#website',
        'url' => $orgUrl,
        'name' => $siteName,
        'inLanguage' => 'ru-RU',
        'publisher' => ['@id' => $orgUrl.'#organization'],
    ];
@endphp

<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<link rel="canonical" href="{{ $seoCanonical }}">
@php
    $llmsHref = '/llms.txt';
    $path = trim((string) request()->path(), '/');
    if ($path === 'blog' || str_starts_with($path, 'blog/')) {
        $llmsHref = '/blog/llms.txt';
    } elseif ($path === 'stati' || str_starts_with($path, 'stati/')) {
        $llmsHref = '/stati/llms.txt';
    } elseif ($path === 'kitaj' || str_starts_with($path, 'kitaj/')) {
        $llmsHref = '/kitaj/llms.txt';
    } elseif ($path === 'poleznye-ssylki' || str_starts_with($path, 'poleznye-ssylki/')) {
        $llmsHref = '/poleznye-ssylki/llms.txt';
    }
@endphp
<link rel="describedby" type="text/plain" title="llms.txt" href="{{ \App\Support\Seo::absolute($llmsHref) }}">
<meta name="robots" content="{{ \App\Support\Seo::robotsMeta(trim($__env->yieldContent('robots'))) }}">
@if ($googleVerification !== '')
    <meta name="google-site-verification" content="{{ $googleVerification }}">
@endif
@if ($yandexVerification !== '')
    <meta name="yandex-verification" content="{{ $yandexVerification }}">
@endif

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="{{ $locale }}">
<meta property="og:type" content="{{ $seoType }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:image" content="{{ $seoImage }}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
@if (filled(config('seo.defaults.twitter')))
    <meta name="twitter:site" content="{{ config('seo.defaults.twitter') }}">
@endif

<script type="application/ld+json">{!! json_encode($organizationSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
<script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@stack('jsonld')
