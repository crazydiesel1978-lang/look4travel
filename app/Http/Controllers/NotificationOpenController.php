<?php

namespace App\Http\Controllers;

use App\Models\NotificationDispatch;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Date;

class NotificationOpenController extends Controller
{
    private const PIXEL_GIF = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    public function __invoke(string $token): Response
    {
        $token = trim($token);

        if ($token !== '' && preg_match('/^[A-Za-z0-9\-]{8,64}$/', $token) === 1) {
            $dispatch = NotificationDispatch::query()
                ->where('tracking_token', $token)
                ->first();

            if ($dispatch) {
                $dispatch->forceFill([
                    'opened_at' => $dispatch->opened_at ?? Date::now(),
                    'open_count' => ((int) $dispatch->open_count) + 1,
                ])->save();
            }
        }

        return response(base64_decode(self::PIXEL_GIF), 200, [
            'Content-Type' => 'image/gif',
            'Content-Length' => (string) strlen((string) base64_decode(self::PIXEL_GIF)),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
