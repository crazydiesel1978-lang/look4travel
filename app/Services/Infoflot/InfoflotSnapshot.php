<?php

namespace App\Services\Infoflot;

use App\Models\InfoflotPayload;
use App\Models\InfoflotSyncRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class InfoflotSnapshot
{
    public function __construct(private InfoflotStore $store) {}

    /**
     * @param  array<string, mixed>  $stats
     */
    public function persist(array $stats, ?string $error = null): InfoflotSyncRun
    {
        $run = InfoflotSyncRun::query()->create([
            'status' => $error ? 'failed' : 'ok',
            'started_at' => now()->subSeconds((int) ($stats['seconds'] ?? 0)),
            'finished_at' => now(),
            'stats' => $stats,
            'error' => $error,
        ]);

        if ($error !== null || ! Schema::hasTable('infoflot_payloads')) {
            return $run;
        }

        InfoflotPayload::query()->update(['sync_run_id' => $run->id]);
        $this->rebuildStructuredTables();

        return $run;
    }

    public function rebuildStructuredTables(): void
    {
        if (! Schema::hasTable('infoflot_cruises')) {
            return;
        }

        $now = now();
        $home = $this->store->get(CruiseCatalog::HOME_CACHE_KEY);
        $page = $this->store->get(CruiseCatalog::PAGE_CACHE_PREFIX.md5(json_encode([]) ?: ''));
        $promos = $this->store->get('infoflot.promos.v1');
        $ships = $this->store->get('infoflot.ships.raw.v1');
        $ids = $this->store->get('infoflot.sitemap.cruise_ids.v1');
        $catalog = $this->store->get(CruiseCatalog::CATALOG_CACHE_KEY);

        DB::transaction(function () use ($home, $page, $promos, $ships, $ids, $catalog, $now): void {
            DB::table('infoflot_cruises')->delete();
            DB::table('infoflot_cruise_details')->delete();
            DB::table('infoflot_ships')->delete();
            DB::table('infoflot_promos')->delete();

            $cards = [];
            foreach (CruiseCatalog::HOME_BUCKETS as $bucket) {
                foreach ((is_array($home) ? ($home[$bucket] ?? []) : []) as $card) {
                    if (is_array($card) && isset($card['id'])) {
                        $cards[(int) $card['id']] = $card;
                    }
                }
            }
            foreach ((is_array($page) ? ($page['collections'] ?? []) : []) as $collection) {
                foreach (($collection['items'] ?? []) as $card) {
                    if (is_array($card) && isset($card['id'])) {
                        $cards[(int) $card['id']] = $card;
                    }
                }
            }
            foreach ((is_array($page) ? ($page['banners'] ?? []) : []) as $card) {
                if (is_array($card) && isset($card['id'])) {
                    $cards[(int) $card['id']] = $card;
                }
            }
            foreach (is_array($catalog) ? $catalog : [] as $card) {
                if (is_array($card) && isset($card['id'])) {
                    $cards[(int) $card['id']] = $card;
                }
            }

            foreach ($cards as $id => $card) {
                DB::table('infoflot_cruises')->insert([
                    'id' => $id,
                    'title' => isset($card['title']) ? mb_substr((string) $card['title'], 0, 255) : null,
                    'type' => isset($card['type']) ? mb_substr((string) $card['type'], 0, 40) : null,
                    'start_date' => $this->dateOrNull($card['startDate'] ?? $card['date'] ?? null),
                    'min_price' => isset($card['price']) && is_numeric($card['price']) ? (int) $card['price'] : null,
                    'ship_id' => isset($card['shipId']) && is_numeric($card['shipId']) ? (int) $card['shipId'] : null,
                    'start_city' => isset($card['startCity']) ? mb_substr((string) $card['startCity'], 0, 255) : null,
                    'card' => json_encode($card, JSON_UNESCAPED_UNICODE),
                    'synced_at' => $now,
                ]);
            }

            foreach (is_array($ids) ? $ids : array_keys($cards) as $cruiseId) {
                $detail = $this->store->get('infoflot.cruise.v1.'.(int) $cruiseId);
                if (! is_array($detail)) {
                    continue;
                }
                DB::table('infoflot_cruise_details')->insert([
                    'cruise_id' => (int) $cruiseId,
                    'payload' => json_encode($detail, JSON_UNESCAPED_UNICODE),
                    'synced_at' => $now,
                ]);
            }

            $shipRows = is_array($ships) ? $ships : [];
            if ($shipRows === []) {
                foreach ($cards as $card) {
                    $shipId = (int) ($card['shipId'] ?? 0);
                    if ($shipId < 1) {
                        continue;
                    }
                    $shipRows[$shipId] = [
                        'id' => $shipId,
                        'name' => $card['ship'] ?? null,
                    ];
                }
                $shipRows = array_values($shipRows);
            }

            foreach ($shipRows as $ship) {
                if (! is_array($ship) || ! isset($ship['id'])) {
                    continue;
                }
                DB::table('infoflot_ships')->insert([
                    'id' => (int) $ship['id'],
                    'name' => isset($ship['name']) ? mb_substr((string) $ship['name'], 0, 255) : null,
                    'type' => isset($ship['type']) ? (int) $ship['type'] : null,
                    'operator_name' => isset($ship['operatorName']) ? mb_substr((string) $ship['operatorName'], 0, 255) : null,
                    'payload' => json_encode($ship, JSON_UNESCAPED_UNICODE),
                    'synced_at' => $now,
                ]);
            }

            foreach (is_array($promos) ? $promos : [] as $promo) {
                if (! is_array($promo)) {
                    continue;
                }
                DB::table('infoflot_promos')->insert([
                    'title' => mb_substr((string) ($promo['title'] ?? ''), 0, 255),
                    'ids' => mb_substr((string) ($promo['ids'] ?? ''), 0, 500),
                    'cruise_count' => (int) ($promo['count'] ?? 0),
                    'text' => (string) ($promo['text'] ?? ''),
                    'synced_at' => $now,
                ]);
            }
        });
    }

    private function dateOrNull(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return substr($value, 0, 10);
        } catch (Throwable) {
            return null;
        }
    }
}
