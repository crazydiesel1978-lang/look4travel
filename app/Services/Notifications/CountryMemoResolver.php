<?php

namespace App\Services\Notifications;

use App\Support\Seo;

class CountryMemoResolver
{
    /**
     * @return array{
     *     guide: ?array<string, mixed>,
     *     country_memo: string,
     *     before_trip: string,
     *     country_memo_url: string,
     *     travel_memo_url: string
     * }
     */
    public function placeholders(?string $country): array
    {
        $guide = $this->findGuide($country);
        $travelMemoUrl = Seo::absolute('/poleznye-ssylki/pamyatka');
        $countryMemoUrl = $guide
            ? Seo::absolute('/poleznye-ssylki/'.$guide['slug'])
            : Seo::absolute('/poleznye-ssylki');

        return [
            'guide' => $guide,
            'country_memo' => $this->countryMemoHtml($guide, (string) $country, $countryMemoUrl),
            'before_trip' => $this->beforeTripHtml($travelMemoUrl),
            'country_memo_url' => $countryMemoUrl,
            'travel_memo_url' => $travelMemoUrl,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findGuide(?string $country): ?array
    {
        $country = trim((string) $country);
        if ($country === '') {
            return null;
        }

        $normalized = $this->normalize($country);
        $guides = config('country_entry_guides', []);

        foreach ($guides as $guide) {
            if (! is_array($guide)) {
                continue;
            }

            $candidates = array_filter([
                $guide['name'] ?? null,
                $guide['name_genitive'] ?? null,
                $guide['slug'] ?? null,
            ]);

            foreach ($candidates as $candidate) {
                $needle = $this->normalize((string) $candidate);
                if ($needle !== '' && (str_contains($normalized, $needle) || str_contains($needle, $normalized))) {
                    return $guide;
                }
            }
        }

        // Common Mag / operator aliases.
        $aliases = [
            'тайланд' => 'thailand',
            'таиланд' => 'thailand',
            'оаэ' => 'uae',
            'эмират' => 'uae',
            'дубай' => 'uae',
            'абу-даби' => 'uae',
            'абу даби' => 'uae',
            'мальдив' => 'maldives',
            'шри-ланк' => 'sri-lanka',
            'шри ланк' => 'sri-lanka',
            'турци' => 'turkey',
            'египет' => 'egypt',
            'хургад' => 'egypt',
            'шарм' => 'egypt',
            'вьетнам' => 'vietnam',
            'нячанг' => 'vietnam',
            'данан' => 'vietnam',
            'фукуок' => 'vietnam',
            'китай' => 'kitaj',
            'хайнань' => 'kitaj',
            'танзан' => 'tanzania',
            'занзибар' => 'tanzania',
            'занзиба' => 'tanzania',
            'индонез' => 'indonesia',
            'бали' => 'indonesia',
            'денпасар' => 'indonesia',
            'сейшел' => 'seychelles',
            'сейшель' => 'seychelles',
            'маэ' => 'seychelles',
            'праслен' => 'seychelles',
            'ла-диг' => 'seychelles',
            'ла диг' => 'seychelles',
            'маврикий' => 'mauritius',
            'маврики' => 'mauritius',
            'гран бае' => 'mauritius',
            'grand baie' => 'mauritius',
            'флик' => 'mauritius',
            'ле морн' => 'mauritius',
            'le morne' => 'mauritius',
            'катар' => 'qatar',
            'доха' => 'qatar',
            'дохе' => 'qatar',
        ];

        foreach ($aliases as $alias => $slug) {
            if (str_contains($normalized, $alias) && isset($guides[$slug]) && is_array($guides[$slug])) {
                return $guides[$slug];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $guide
     */
    private function countryMemoHtml(?array $guide, string $country, string $url): string
    {
        if ($guide === null) {
            $label = $country !== '' ? e($country) : 'вашей страны';

            return '<div style="margin:18px 0;padding:16px 16px 14px;border:1px solid #e5eaf0;border-radius:14px;background:#f7f9fc;">'
                .'<p style="margin:0 0 8px;font-size:15px;font-weight:800;color:#16324a;">Памятка по стране</p>'
                .'<p style="margin:0 0 10px;font-size:14px;line-height:1.55;color:#3b4a5a;">Для направления <strong>'.$label.'</strong> откройте подборку гидов по въезду и правилам поездки.</p>'
                .'<p style="margin:0;"><a href="'.e($url).'" style="color:#f09008;font-weight:700;text-decoration:underline;">Открыть полезные ссылки</a></p>'
                .'</div>';
        }

        $name = (string) ($guide['name'] ?? 'страна');
        $tagline = (string) ($guide['tagline'] ?? '');
        $entrySummary = (string) ($guide['entry']['summary'] ?? '');
        $entryPoints = array_slice(array_values(array_filter($guide['entry']['points'] ?? [])), 0, 4);
        $touristPoints = array_slice(array_values(array_filter($guide['tourist']['points'] ?? [])), 0, 3);
        $callout = is_array($guide['callout'] ?? null) ? $guide['callout'] : null;

        $html = '<div style="margin:18px 0;padding:16px 16px 14px;border:1px solid #e5eaf0;border-radius:14px;background:#f7f9fc;">'
            .'<p style="margin:0 0 6px;font-size:15px;font-weight:800;color:#16324a;">Памятка по стране: '.e($name).'</p>';

        if ($tagline !== '') {
            $html .= '<p style="margin:0 0 10px;font-size:13px;color:#f09008;font-weight:700;">'.e($tagline).'</p>';
        }

        if ($entrySummary !== '') {
            $html .= '<p style="margin:0 0 10px;font-size:14px;line-height:1.55;color:#3b4a5a;">'.e($entrySummary).'</p>';
        }

        if ($callout !== null) {
            $html .= '<div style="margin:0 0 12px;padding:12px 14px;border-radius:12px;background:#fff8ef;border:1px solid #f0dfc4;">'
                .'<p style="margin:0 0 6px;font-size:14px;font-weight:800;color:#16324a;">'.e((string) ($callout['title'] ?? '')).'</p>';
            if (filled($callout['summary'] ?? null)) {
                $html .= '<p style="margin:0 0 8px;font-size:14px;line-height:1.55;color:#3b4a5a;">'.e((string) $callout['summary']).'</p>';
            }
            $calloutPoints = array_slice(array_values(array_filter($callout['points'] ?? [])), 0, 4);
            if ($calloutPoints !== []) {
                $html .= '<ul style="margin:0;padding-left:18px;color:#3b4a5a;font-size:14px;line-height:1.5;">';
                foreach ($calloutPoints as $point) {
                    $html .= '<li style="margin:0 0 4px;">'.e((string) $point).'</li>';
                }
                $html .= '</ul>';
            }
            $html .= '</div>';
        }

        if ($entryPoints !== []) {
            $html .= '<p style="margin:0 0 6px;font-size:13px;font-weight:700;color:#16324a;">Въезд и документы</p><ul style="margin:0 0 12px;padding-left:18px;color:#3b4a5a;font-size:14px;line-height:1.5;">';
            foreach ($entryPoints as $point) {
                $html .= '<li style="margin:0 0 4px;">'.e((string) $point).'</li>';
            }
            $html .= '</ul>';
        }

        if ($touristPoints !== []) {
            $html .= '<p style="margin:0 0 6px;font-size:13px;font-weight:700;color:#16324a;">Что важно туристу</p><ul style="margin:0 0 12px;padding-left:18px;color:#3b4a5a;font-size:14px;line-height:1.5;">';
            foreach ($touristPoints as $point) {
                $html .= '<li style="margin:0 0 4px;">'.e((string) $point).'</li>';
            }
            $html .= '</ul>';
        }

        $html .= '<p style="margin:0;"><a href="'.e($url).'" style="color:#f09008;font-weight:700;text-decoration:underline;">Полная памятка по '.e((string) ($guide['name_genitive'] ?? $name)).'</a></p>'
            .'</div>';

        return $html;
    }

    private function beforeTripHtml(string $url): string
    {
        $memo = config('travel_memo.before_trip', []);
        $title = (string) ($memo['title'] ?? 'Перед вылетом');
        $lead = (string) ($memo['lead'] ?? '');
        $items = array_values(array_filter($memo['items'] ?? []));

        $html = '<div style="margin:18px 0;padding:16px 16px 14px;border:1px solid #e5eaf0;border-radius:14px;background:#fff8ef;">'
            .'<p style="margin:0 0 6px;font-size:15px;font-weight:800;color:#16324a;">'.e($title).'</p>';

        if ($lead !== '') {
            $html .= '<p style="margin:0 0 10px;font-size:14px;line-height:1.55;color:#3b4a5a;">'.e($lead).'</p>';
        }

        if ($items !== []) {
            $html .= '<ul style="margin:0 0 12px;padding-left:18px;color:#3b4a5a;font-size:14px;line-height:1.5;">';
            foreach ($items as $item) {
                $html .= '<li style="margin:0 0 4px;">'.e((string) $item).'</li>';
            }
            $html .= '</ul>';
        }

        $html .= '<p style="margin:0;"><a href="'.e($url).'" style="color:#f09008;font-weight:700;text-decoration:underline;">Полная памятка туриста</a></p>'
            .'</div>';

        return $html;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = str_replace(['ё'], ['е'], $value);

        return preg_replace('/\s+/u', ' ', $value) ?? $value;
    }
}
