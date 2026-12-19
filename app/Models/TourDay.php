<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;

#[Fillable(['tour_id', 'tour_program_variant_id', 'sort', 'day_label', 'cities', 'body', 'image_path'])]
class TourDay extends Model
{
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(TourProgramVariant::class, 'tour_program_variant_id');
    }

    public function attractions(): BelongsToMany
    {
        return $this->belongsToMany(Attraction::class, 'tour_day_attraction');
    }

    public function links(): HasMany
    {
        return $this->hasMany(TourDayLink::class)->orderBy('sort');
    }

    /**
     * @return list<array{type: 'p'|'ul', items: list<HtmlString>}>
     */
    public function linkedBlocks(?string $image = null): array
    {
        $targets = [];
        foreach ($this->links as $link) {
            $attraction = $link->attraction;
            if (! $attraction || blank($attraction->description)) {
                continue;
            }
            $label = $this->normalize($link->label);
            if ($label !== '' && ! isset($targets[$label])) {
                $targets[$label] = $attraction;
            }
        }
        uksort($targets, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        $blocks = [];
        foreach ($this->bodyBlocks() as $block) {
            $block['items'] = array_map(
                function (string $text) use (&$targets, $image) {
                    return $this->linkText($text, $targets, $image);
                },
                $block['items'],
            );
            $blocks[] = $block;
        }

        return $blocks;
    }

    /**
     * @param  array<string, Attraction>  $targets
     */
    private function linkText(string $text, array &$targets, ?string $image): HtmlString
    {
        $text = preg_replace('/\s+([,.;:!?)])/u', '$1', $this->normalize($text)) ?? $text;
        $tokens = [];

        foreach ($targets as $label => $attraction) {
            $position = mb_stripos($text, $label);
            if ($position === false) {
                continue;
            }
            unset($targets[$label]);
            $original = mb_substr($text, $position, mb_strlen($label));
            $token = "\u{E000}".count($tokens)."\u{E001}";
            $tokens[$token] = sprintf(
                '<button class="inline-link inline-link-%s" type="button" data-sight="%d"%s>%s</button>',
                e($attraction->type ?: 'sight'),
                $attraction->id,
                $image ? ' data-image="'.e($image).'"' : '',
                e($original),
            );
            $text = mb_substr($text, 0, $position).$token.mb_substr($text, $position + mb_strlen($label));
        }

        return new HtmlString(strtr(e($text), $tokens));
    }

    private function normalize(string $text): string
    {
        $text = str_replace("\xc2\xa0", ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    public function imageUrl(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        return '/storage/'.ltrim($this->image_path, '/');
    }

    /**
     * @return list<string>
     */
    public function cityNames(): array
    {
        if (blank($this->cities)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $this->cities))));
    }

    public function teaser(): ?string
    {
        foreach ($this->lines() as $line) {
            return mb_strimwidth(ltrim($line, '• '), 0, 90, '…');
        }

        return null;
    }

    /**
     * @return list<array{type: 'p'|'ul', items: list<string>}>
     */
    public function bodyBlocks(): array
    {
        $blocks = [];

        foreach ($this->lines() as $line) {
            $isItem = str_starts_with($line, '•');
            $text = $isItem ? trim(ltrim($line, '• ')) : $line;
            $type = $isItem ? 'ul' : 'p';
            $last = array_key_last($blocks);

            if ($type === 'ul' && $last !== null && $blocks[$last]['type'] === 'ul') {
                $blocks[$last]['items'][] = $text;

                continue;
            }

            $blocks[] = ['type' => $type, 'items' => [$text]];
        }

        return $blocks;
    }

    /**
     * @return list<string>
     */
    private function lines(): array
    {
        $lines = preg_split('/\R/u', (string) $this->body) ?: [];
        $clean = [];

        foreach ($lines as $line) {
            $line = trim(str_replace("\xc2\xa0", ' ', $line));
            $line = trim(preg_replace('/\s*\|\s*$/u', '', $line) ?? $line);
            if ($line !== '' && $line !== '|') {
                $clean[] = $line;
            }
        }

        return $clean;
    }
}
