<?php

namespace App\Http\Controllers;

use App\Models\InfoflotSyncRun;
use App\Services\Infoflot\InfoflotClient;
use App\Services\Infoflot\InfoflotStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(InfoflotClient $client, InfoflotStore $store): JsonResponse
    {
        $mysql = $this->mysqlOk();
        $redis = $this->redisOk();
        $key = $client->configured();
        $showcase = $store->hasShowcase();
        $sync = InfoflotSyncRun::latestSuccessful();
        $ageHours = $sync?->finished_at ? $sync->finished_at->diffInMinutes(now()) / 60 : null;
        $fresh = $ageHours !== null && $ageHours <= 40;

        $ok = $mysql && $redis && $key && $showcase && $fresh;

        return response()->json([
            'ok' => $ok,
            'mysql' => $mysql,
            'redis' => $redis,
            'infoflot_key' => $key,
            'showcase' => $showcase,
            'sync_fresh' => $fresh,
            'last_sync_at' => $sync?->finished_at?->toIso8601String(),
            'last_sync_age_hours' => $ageHours !== null ? round($ageHours, 2) : null,
            'cruises' => $this->count('infoflot_cruises'),
            'details' => $this->count('infoflot_cruise_details'),
            'ships' => $this->count('infoflot_ships'),
        ], $ok ? 200 : 503);
    }

    private function mysqlOk(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function redisOk(): bool
    {
        try {
            Redis::connection()->ping();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function count(string $table): int
    {
        try {
            return (int) DB::table($table)->count();
        } catch (Throwable) {
            return 0;
        }
    }
}
