<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Метрика — токен</title>
    <style>
        body { font-family: Manrope, system-ui, sans-serif; background: #f4f7fb; color: #1f2a37; margin: 0; padding: 32px 16px; }
        .card { max-width: 560px; margin: 0 auto; background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,.06); }
        h1 { margin: 0 0 8px; font-size: 22px; }
        p { color: #526274; line-height: 1.45; }
        label { display: block; margin: 16px 0 6px; font-weight: 700; font-size: 14px; }
        input { width: 100%; box-sizing: border-box; border: 1px solid #d7e0ea; border-radius: 10px; padding: 12px 14px; font: inherit; }
        button { margin-top: 18px; border: 0; border-radius: 10px; background: #f09008; color: #fff; font-weight: 800; padding: 12px 16px; cursor: pointer; }
        .status { margin: 16px 0; padding: 12px 14px; border-radius: 12px; }
        .ok { background: #ecfdf3; color: #166534; }
        .bad { background: #fef2f2; color: #991b1b; }
        .hint { font-size: 13px; }
        a { color: #f09008; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Яндекс.Метрика</h1>
        <p class="hint">Запасная форма без Livewire. Нужен <strong>access_token</strong> (обычно начинается с <code>y0_</code>), не ClientID/secret.</p>

        @if (session('metrika_status'))
            <div class="status {{ session('metrika_status.ok') ? 'ok' : 'bad' }}">
                <strong>{{ session('metrika_status.title') }}</strong><br>
                {{ session('metrika_status.body') }}
            </div>
        @endif

        <form method="post" action="{{ url('/admin/metrika-setup') }}">
            @csrf
            <label for="metrika_counter_id">ID счётчика</label>
            <input id="metrika_counter_id" name="metrika_counter_id" value="{{ old('metrika_counter_id', $counterId) }}" required>

            <label for="metrika_oauth_token">OAuth access_token</label>
            <input id="metrika_oauth_token" name="metrika_oauth_token" type="password" placeholder="{{ $hasToken ? 'Токен уже сохранён — вставьте новый, чтобы заменить' : 'y0_...' }}">

            <button type="submit">Сохранить и проверить</button>
        </form>

        <p class="hint" style="margin-top:18px"><a href="{{ url('/admin/metrika') }}">Вернуться в Filament</a></p>
    </div>
</body>
</html>
