<?php

namespace App\Http\Controllers;

use App\Services\Max\MaxBlogSync;
use App\Services\Max\MaxClient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MaxWebhookController extends Controller
{
    public function __invoke(Request $request, MaxClient $max, MaxBlogSync $sync): Response
    {
        $secret = $max->webhookSecret();
        if (filled($secret) && $request->header('X-Max-Bot-Api-Secret') !== $secret) {
            abort(403);
        }

        $payload = $request->all();
        if (is_array($payload)) {
            $sync->handleUpdate($payload);
        }

        return response('ok');
    }
}
