<div class="space-y-3 max-w-full overflow-x-hidden">
    <div class="text-sm text-gray-600 dark:text-gray-300 space-y-1">
        <div><strong>Кому:</strong> {{ $record->recipient_name }} &lt;{{ $record->recipient_email }}&gt;</div>
        @if (filled($record->rendered_subject))
            <div><strong>Тема:</strong> {{ $record->rendered_subject }}</div>
        @endif
        @if (filled(data_get($record->context, 'manager')))
            <div><strong>Менеджер:</strong> {{ data_get($record->context, 'manager') }}</div>
        @endif
        <div><strong>Доставка:</strong> {{ $record->deliveryLabel() }}</div>
        <div>
            <strong>Прочитано:</strong>
            @if ($record->opened_at)
                {{ $record->opened_at->format('d.m.Y H:i') }}
                @if ($record->open_count > 1)
                    (открытий: {{ $record->open_count }})
                @endif
            @else
                пока нет
            @endif
        </div>
        <div>
            <strong>Отписка:</strong>
            @if ($record->isUnsubscribed())
                да
                @if ($record->unsubscribed_at)
                    ({{ $record->unsubscribed_at->format('d.m.Y H:i') }})
                @endif
            @else
                нет
            @endif
        </div>
    </div>

    <div class="flex items-center justify-between gap-3">
        <div class="text-sm font-medium text-gray-700 dark:text-gray-200">Превью</div>
        <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5 dark:border-gray-700 dark:bg-gray-800">
            <button
                type="button"
                wire:click="setMode('desktop')"
                wire:loading.attr="disabled"
                @class([
                    'rounded-md px-3 py-1.5 text-sm font-medium transition',
                    'bg-white text-gray-900 shadow-sm dark:bg-gray-700 dark:text-white' => $mode === 'desktop',
                    'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' => $mode !== 'desktop',
                ])
            >
                Десктоп
            </button>
            <button
                type="button"
                wire:click="setMode('mobile')"
                wire:loading.attr="disabled"
                @class([
                    'rounded-md px-3 py-1.5 text-sm font-medium transition',
                    'bg-white text-gray-900 shadow-sm dark:bg-gray-700 dark:text-white' => $mode === 'mobile',
                    'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' => $mode !== 'mobile',
                ])
            >
                Мобильный
            </button>
        </div>
    </div>

    <div
        @class([
            'w-full max-w-full overflow-x-hidden rounded-xl border border-gray-200 bg-gray-100 p-3 dark:border-gray-700 dark:bg-gray-900/40',
            'flex justify-center' => $isMobile,
        ])
    >
        <div
            @class([
                'overflow-hidden bg-white shadow-sm transition-all duration-200',
                'w-full rounded-xl border border-gray-200 dark:border-gray-600' => ! $isMobile,
                'mx-auto' => $isMobile,
            ])
            @style([
                'width: min(100%, 375px)' => $isMobile,
                'border-radius: 24px' => $isMobile,
                'border: 8px solid #111827' => $isMobile,
            ])
            wire:key="preview-frame-{{ $mode }}"
        >
            <iframe
                title="Письмо как у клиента"
                srcdoc="{!! $srcdoc !!}"
                sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                referrerpolicy="no-referrer"
                class="block w-full max-w-full border-0"
                style="min-height: 70vh; height: 70vh; background: #fff; overflow-x: hidden;"
            ></iframe>
        </div>
    </div>
</div>
