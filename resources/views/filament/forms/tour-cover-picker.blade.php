@php
    /** @var \Filament\Forms\Components\ViewField $field */
    $statePath = $field->getStatePath();
    $record = $field->getRecord();
    $options = [];

    if ($record instanceof \App\Models\Tour) {
        $photos = $get('cover_photos') ?? $record->cover_photos;
        $record->cover_photos = is_array($photos) ? $photos : $record->cover_photos;
        $record->loadMissing(['days.attractions']);
        $options = $record->adminCoverOptions();
    }

    $state = $get($field->getName());
@endphp

<style>
    .l4t-cover-picker {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        max-height: 220px;
        overflow-y: auto;
        padding: 2px;
    }

    .l4t-cover-option {
        position: relative;
        width: 72px;
        height: 72px;
        flex: 0 0 72px;
        margin: 0;
        border: 1px solid rgba(128, 128, 128, .35);
        border-radius: 10px;
        overflow: hidden;
        background: #f3f4f6;
        cursor: pointer;
    }

    .l4t-cover-option input {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
        margin: 0;
    }

    .l4t-cover-option img {
        display: block;
        width: 72px !important;
        height: 72px !important;
        max-width: 72px !important;
        max-height: 72px !important;
        object-fit: cover;
    }

    .l4t-cover-option-auto {
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.2;
        color: #6b7280;
        padding: 4px;
        box-sizing: border-box;
    }

    .l4t-cover-option.is-selected,
    .l4t-cover-option:has(input:checked) {
        outline: 2px solid #f59e0b;
        outline-offset: 1px;
        border-color: #f59e0b;
    }

    .l4t-cover-option.is-selected .l4t-cover-option-auto,
    .l4t-cover-option:has(input:checked) .l4t-cover-option-auto {
        color: #b45309;
        background: #fff7ed;
    }

    .l4t-cover-badge {
        position: absolute;
        left: 4px;
        bottom: 4px;
        z-index: 1;
        padding: 1px 5px;
        border-radius: 999px;
        background: rgba(17, 24, 39, .78);
        color: #fff;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .02em;
        pointer-events: none;
    }

    .l4t-cover-empty {
        margin: 0;
        font-size: 12px;
        color: #6b7280;
    }
</style>

<x-filament-forms::field-wrapper :field="$field">
    <div wire:key="tour-cover-picker-{{ md5(json_encode(array_keys($options)).'|'.(string) $state) }}">
        @if ($options === [])
            <p class="l4t-cover-empty">Нет фото — загрузите выше или добавьте картинки в программу.</p>
        @else
            <div class="l4t-cover-picker" role="radiogroup" aria-label="Обложка для главной">
                <label @class(['l4t-cover-option', 'l4t-cover-option-auto', 'is-selected' => blank($state)]) title="Автоматически">
                    <input
                        type="radio"
                        name="{{ $statePath }}"
                        value=""
                        wire:model.live="{{ $statePath }}"
                        @checked(blank($state))
                    >
                    Авто
                </label>

                @foreach ($options as $url => $label)
                    <label
                        @class(['l4t-cover-option', 'is-selected' => $state === $url])
                        title="{{ $label }}"
                    >
                        <input
                            type="radio"
                            name="{{ $statePath }}"
                            value="{{ $url }}"
                            wire:model.live="{{ $statePath }}"
                            @checked($state === $url)
                        >
                        <img src="{{ $url }}" alt="{{ $label }}" loading="lazy" width="72" height="72">
                        @if ($state === $url)
                            <span class="l4t-cover-badge">Главное</span>
                        @endif
                    </label>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-forms::field-wrapper>
