<?php

namespace App\Http\Controllers;

use App\Services\Metrika\LivePickersEstimator;
use Illuminate\Http\JsonResponse;

class LivePickersController extends Controller
{
    public function __invoke(LivePickersEstimator $estimator): JsonResponse
    {
        $payload = $estimator->current();

        return response()->json([
            'count' => $payload['count'],
            'resting' => $payload['resting'],
            'text' => $payload['text'],
            'html' => $payload['html'],
            'updated_at' => $payload['updated_at'],
        ])->header('Cache-Control', 'public, max-age=30, s-maxage=30');
    }
}
