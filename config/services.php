<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'infoflot' => [
        'url' => env('INFOFLOT_URL', 'https://restapi.infoflot.com'),
        'key' => env('INFOFLOT_KEY'),
        // Web requests serve catalog/home/detail from cache only; cron warms the cache.
        'live_http' => filter_var(env('INFOFLOT_LIVE_HTTP', false), FILTER_VALIDATE_BOOL),
        // Search with filters calls Infoflot from HTTP only when true. Default: local snapshot.
        'search_live' => filter_var(env('INFOFLOT_SEARCH_LIVE', false), FILTER_VALIDATE_BOOL),
        'cache_ttl' => [
            'home' => (int) env('INFOFLOT_CACHE_HOME', 129600),
            'page' => (int) env('INFOFLOT_CACHE_PAGE', 129600),
            'search' => (int) env('INFOFLOT_CACHE_SEARCH', 1800),
            'buttons' => (int) env('INFOFLOT_CACHE_BUTTONS', 129600),
            'ships' => (int) env('INFOFLOT_CACHE_SHIPS', 129600),
            'cruise' => (int) env('INFOFLOT_CACHE_CRUISE', 129600),
        ],
    ],

    'page_cache' => filter_var(env('PAGE_CACHE', true), FILTER_VALIDATE_BOOL),
    'page_cache_ttl' => (int) env('PAGE_CACHE_TTL', 60),

    'tochka' => [
        'url' => env('TOCHKA_URL', 'https://enter.tochka.com/uapi'),
        'jwt' => env('TOCHKA_JWT'),
        'client_id' => env('TOCHKA_CLIENT_ID'),
        'account_id' => env('TOCHKA_ACCOUNT_ID'),
        'merchant_id' => env('TOCHKA_MERCHANT_ID'),
        'customer_code' => env('TOCHKA_CUSTOMER_CODE'),
        'public_key_url' => env('TOCHKA_PUBLIC_KEY_URL', 'https://enter.tochka.com/doc/openapi/static/keys/public'),
        'sbp_ttl_minutes' => (int) env('TOCHKA_SBP_TTL_MINUTES', 1440),
        // Сертификаты Точки подписаны Russian Trusted CA (Минцифры).
        'ca_bundle' => env('TOCHKA_CA_BUNDLE', resource_path('certs/russian_trusted_root_ca.pem')),
        'verify_ssl' => filter_var(env('TOCHKA_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),
    ],

    'mag_travel' => [
        'url' => env('MAG_TRAVEL_URL', 'https://2015.mag.travel/tourclient'),
        'oauth_name' => env('MAG_TRAVEL_OAUTH_NAME'),
        'client_secret' => env('MAG_TRAVEL_CLIENT_SECRET'),
        'referer' => env('MAG_TRAVEL_REFERER', 'localhost'),
    ],

    'metrika' => [
        'url' => env('METRIKA_URL', 'https://api-metrika.yandex.net'),
        'counter_id' => env('METRIKA_COUNTER_ID', '61666258'),
        'oauth_token' => env('METRIKA_OAUTH_TOKEN'),
        'window_minutes' => (int) env('METRIKA_LIVE_WINDOW_MINUTES', 10),
    ],

    'max' => [
        'url' => env('MAX_API_URL', 'https://platform-api2.max.ru'),
        'bot_token' => env('MAX_BOT_TOKEN'),
        'chat_id' => env('MAX_CHAT_ID'),
        'webhook_secret' => env('MAX_WEBHOOK_SECRET'),
        'channel_url' => env('MAX_CHANNEL_URL'),
        'ca_bundle' => env('MAX_CA_BUNDLE', resource_path('certs/russian_trusted_root_ca.pem')),
        'verify_ssl' => filter_var(env('MAX_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),
        'media_image_max_edge' => (int) env('MAX_MEDIA_IMAGE_MAX_EDGE', 1600),
        'media_image_quality' => (int) env('MAX_MEDIA_IMAGE_QUALITY', 78),
        'media_image_max_kb' => (int) env('MAX_MEDIA_IMAGE_MAX_KB', 1536),
        'media_store_videos' => filter_var(env('MAX_MEDIA_STORE_VIDEOS', true), FILTER_VALIDATE_BOOL),
        'media_video_max_width' => (int) env('MAX_MEDIA_VIDEO_MAX_WIDTH', 720),
        'media_video_crf' => (int) env('MAX_MEDIA_VIDEO_CRF', 30),
        'media_video_audio_bitrate_k' => (int) env('MAX_MEDIA_VIDEO_AUDIO_BITRATE_K', 80),
        'media_video_max_mb' => (int) env('MAX_MEDIA_VIDEO_MAX_MB', 12),
        'media_video_timeout' => (int) env('MAX_MEDIA_VIDEO_TIMEOUT', 180),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
