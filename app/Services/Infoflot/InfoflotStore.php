<?php

namespace App\Services\Infoflot;

use App\Models\InfoflotPayload;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class InfoflotStore
{
    public function get(string $key): mixed
    {
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached;
        }

        $payload = $this->readPayload($key);
        if ($payload === null) {
            return null;
        }

        Cache::put($key, $payload, $this->ttlFor($key));

        return $payload;
    }

    public function put(string $key, mixed $value, int $ttl): void
    {
        Cache::put($key, $value, $ttl);
        $this->writePayload($key, $value);
    }

    public function hasShowcase(): bool
    {
        $home = $this->get(CruiseCatalog::HOME_CACHE_KEY);
        $page = $this->get(CruiseCatalog::PAGE_CACHE_PREFIX.md5(json_encode([]) ?: ''));

        $homeOk = is_array($home)
            && collect(CruiseCatalog::HOME_BUCKETS)->every(
                fn (string $bucket): bool => ($home[$bucket] ?? []) !== []
            );
        $pageOk = is_array($page)
            && ((($page['collections'] ?? []) !== []) || (($page['banners'] ?? []) !== []));

        return $homeOk && $pageOk;
    }

    private function readPayload(string $key): mixed
    {
        try {
            if (! Schema::hasTable('infoflot_payloads')) {
                return null;
            }

            $row = InfoflotPayload::query()->find($key);

            return $row?->payload;
        } catch (Throwable) {
            return null;
        }
    }

    private function writePayload(string $key, mixed $value): void
    {
        try {
            if (! Schema::hasTable('infoflot_payloads')) {
                return;
            }

            InfoflotPayload::query()->updateOrCreate(
                ['key' => $key],
                [
                    'payload' => $value,
                    'synced_at' => now(),
                ],
            );
        } catch (Throwable) {
            // Cache remains the hot path if the snapshot table is unavailable.
        }
    }

    private function ttlFor(string $key): int
    {
        if (str_starts_with($key, 'infoflot.cruise.')) {
            return max(60, (int) config('services.infoflot.cache_ttl.cruise', 129600));
        }
        if (str_contains($key, '.ships.')) {
            return max(60, (int) config('services.infoflot.cache_ttl.ships', 129600));
        }
        if (str_contains($key, '.home.')) {
            return max(60, (int) config('services.infoflot.cache_ttl.home', 129600));
        }
        if (str_contains($key, '.buttons.')) {
            return max(60, (int) config('services.infoflot.cache_ttl.buttons', 129600));
        }

        return max(60, (int) config('services.infoflot.cache_ttl.page', 129600));
    }
}
