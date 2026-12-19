<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\Metrika\LivePickersEstimator;
use App\Services\Metrika\MetrikaClient;
use App\Services\Metrika\MetrikaException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MetrikaTokenController extends Controller
{
    public function edit(): View
    {
        $setting = SiteSetting::current();

        return view('admin.metrika-token', [
            'counterId' => $setting->metrika_counter_id ?: config('services.metrika.counter_id'),
            'hasToken' => filled($setting->metrika_oauth_token) || filled(config('services.metrika.oauth_token')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'metrika_counter_id' => ['required', 'string', 'max:32'],
            'metrika_oauth_token' => ['nullable', 'string', 'max:2000'],
        ]);

        $setting = SiteSetting::current();
        $payload = [
            'metrika_counter_id' => $data['metrika_counter_id'],
        ];

        if (filled($data['metrika_oauth_token'] ?? null)) {
            $payload['metrika_oauth_token'] = trim((string) $data['metrika_oauth_token']);
        }

        $setting->update($payload);

        try {
            if (! app(MetrikaClient::class)->configured()) {
                return back()->with('metrika_status', [
                    'ok' => false,
                    'title' => 'Сохранено без токена',
                    'body' => 'Вставьте access_token и отправьте форму ещё раз.',
                ]);
            }

            $result = app(MetrikaClient::class)->recentUsers((int) config('services.metrika.window_minutes', 10));
            $live = app(LivePickersEstimator::class)->refresh();

            return back()->with('metrika_status', [
                'ok' => true,
                'title' => 'Метрика отвечает',
                'body' => sprintf(
                    'За окно: %s. На сайте покажем: %s (%s).',
                    number_format($result['users'], 0, ',', ' '),
                    $live['count'],
                    $live['source'],
                ),
            ]);
        } catch (MetrikaException $exception) {
            return back()->with('metrika_status', [
                'ok' => false,
                'title' => 'Токен сохранён, но API не ответил',
                'body' => $exception->getMessage(),
            ]);
        }
    }
}
