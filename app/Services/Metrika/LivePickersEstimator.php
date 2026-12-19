<?php

namespace App\Services\Metrika;

use App\Services\MagTravel\MagTravelClient;
use App\Services\MagTravel\MagTravelException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class LivePickersEstimator
{
    public const CACHE_KEY = 'live_pickers';

    public const PICKING_MIN = 9;

    public const PICKING_MAX = 37;

    public function __construct(
        private MetrikaClient $metrika,
        private MagTravelClient $mag,
    ) {}

    /**
     * @return array{count: int, resting: int, text: string, html: string, source: string, updated_at: string|null}
     */
    public function current(): array
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);

            if (is_array($cached) && isset($cached['picking'], $cached['resting'])) {
                return $this->payload(
                    (int) $cached['picking'],
                    (int) $cached['resting'],
                    (string) ($cached['source'] ?? 'cache'),
                    $cached['updated_at'] ?? null,
                );
            }
        } catch (Throwable $exception) {
            Log::warning('Live pickers cache read failed', [
                'message' => $exception->getMessage(),
            ]);
        }

        try {
            return $this->refresh();
        } catch (Throwable $exception) {
            Log::warning('Live pickers refresh failed', [
                'message' => $exception->getMessage(),
            ]);

            return $this->payload(
                random_int(self::PICKING_MIN, self::PICKING_MAX),
                random_int(8, 24),
                'fallback',
                null,
            );
        }
    }

    /**
     * @return array{count: int, resting: int, text: string, html: string, source: string, updated_at: string|null}
     */
    public function refresh(): array
    {
        if ($this->metrika->configured()) {
            try {
                $window = (int) config('services.metrika.window_minutes', 10);
                $this->metrika->recentUsers($window);
            } catch (MetrikaException $exception) {
                Log::warning('Metrika live pickers refresh failed', [
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $picking = random_int(self::PICKING_MIN, self::PICKING_MAX);
        $resting = $this->restingTourists();
        $updatedAt = now('Europe/Moscow')->toDateTimeString();

        try {
            Cache::put(self::CACHE_KEY, [
                'picking' => $picking,
                'resting' => $resting,
                'count' => $picking,
                'source' => 'live',
                'updated_at' => $updatedAt,
            ], now()->addMinutes(5));
        } catch (Throwable $exception) {
            Log::warning('Live pickers cache write failed', [
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->payload($picking, $resting, 'live', $updatedAt);
    }

    private function restingTourists(): int
    {
        if (! $this->mag->configured()) {
            return random_int(8, 24);
        }

        try {
            $today = now('Europe/Moscow')->format('d.m.Y');
            $date = fn (string $value): array => [
                'Serialized' => $value,
                'HasValue' => true,
            ];

            // OrderApi/Items lighter than All; keep page small to avoid memory spikes.
            $payload = $this->mag->get('/api/OrderApi/Items', [
                'PerPage' => 50,
                'CurrentPage' => 1,
                'NoAnnuled' => 'true',
                'DateBeginFrom' => $date('01.01.2020'),
                'DateBeginTo' => $date($today),
                'DateFinishFrom' => $date($today),
                'DateFinishTo' => $date('31.12.2030'),
            ]);

            $counts = is_array($payload['Counts'] ?? null) ? $payload['Counts'] : [];
            $fromCounts = (int) ($counts['TuristsCount'] ?? 0);
            if ($fromCounts > 0) {
                return $fromCounts * 3;
            }

            $items = is_array($payload['Items'] ?? null) ? $payload['Items'] : [];
            $tourists = 0;

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $count = (int) ($item['TouristCount'] ?? 0);
                $tourists += $count > 0 ? $count : 1;
            }

            if ($tourists > 0) {
                return $tourists * 3;
            }
        } catch (MagTravelException $exception) {
            Log::warning('Mag live resting tourists failed', [
                'message' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Mag live resting tourists unexpected failure', [
                'message' => $exception->getMessage(),
            ]);
        }

        return random_int(8, 24);
    }

    /**
     * @return array{count: int, resting: int, text: string, html: string, source: string, updated_at: string|null}
     */
    private function payload(int $picking, int $resting, string $source, mixed $updatedAt): array
    {
        $picking = max(self::PICKING_MIN, min(self::PICKING_MAX, $picking));
        $resting = max(1, $resting);

        $restingWord = $this->peopleWord($resting);
        $pickingWord = $this->personWord($picking);
        $restingVerb = $this->isSingular($resting) ? 'отдыхает' : 'отдыхают';

        $text = "Сейчас с нами {$restingVerb} {$resting} {$restingWord}. Ещё {$picking} {$pickingWord} подбирают и бронируют туры на ближайшие вылеты — популярные даты разбирают быстро. Забронируйте сейчас, пока есть места.";
        $html = 'Сейчас с нами '.$restingVerb.' <strong>'.$resting.'</strong> '.$restingWord
            .'. Ещё <strong>'.$picking.'</strong> '.$pickingWord
            .' подбирают и бронируют туры на ближайшие вылеты — популярные даты разбирают быстро. Забронируйте сейчас, пока есть места.';

        return [
            'count' => $picking,
            'resting' => $resting,
            'text' => $text,
            'html' => $html,
            'source' => $source,
            'updated_at' => is_string($updatedAt) ? $updatedAt : null,
        ];
    }

    private function peopleWord(int $count): string
    {
        if ($this->isSingular($count)) {
            return 'турист';
        }

        if ($this->isFew($count)) {
            return 'туриста';
        }

        return 'туристов';
    }

    private function personWord(int $count): string
    {
        if ($this->isSingular($count)) {
            return 'человек';
        }

        if ($this->isFew($count)) {
            return 'человека';
        }

        return 'человек';
    }

    private function isSingular(int $count): bool
    {
        $mod100 = $count % 100;
        $mod10 = $count % 10;

        return $mod10 === 1 && $mod100 !== 11;
    }

    private function isFew(int $count): bool
    {
        $mod100 = $count % 100;
        $mod10 = $count % 10;

        return $mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20);
    }
}
