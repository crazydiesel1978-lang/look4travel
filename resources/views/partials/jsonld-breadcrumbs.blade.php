@php
    $breadcrumbSchema = \App\Support\Seo::breadcrumbList($items ?? []);
@endphp
@if (($breadcrumbSchema['itemListElement'] ?? []) !== [])
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endif
