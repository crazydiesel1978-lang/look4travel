@php
    $filters = $filters ?? [];
    $cities = $cities ?? [];
    $ships = $ships ?? [];
    $tab = match (true) {
        ($filters['type'] ?? '') === 'sea' => 'sea',
        ($filters['type'] ?? '') === 'river' && (string) ($filters['river'] ?? '') === '96' => 'river-world',
        ($filters['type'] ?? '') === 'river' => 'river-ru',
        default => 'sea',
    };

    $destination = '';
    if (! empty($filters['region'])) {
        $destination = 'region-'.$filters['region'];
    } elseif (! empty($filters['route'])) {
        $destination = 'route-'.$filters['route'];
    } elseif (! empty($filters['river']) && (string) $filters['river'] !== '96') {
        $destination = 'river-'.$filters['river'];
    } elseif (! empty($filters['country'])) {
        $destination = 'country-'.$filters['country'];
    }

    $month = '';
    if (! empty($filters['from']) && preg_match('/^(\d{4}-\d{2})/', (string) $filters['from'], $m)) {
        $month = $m[1];
    }

    $adults = (string) (request('adults') ?: '2');
    $nights = (string) ($filters['nights'] ?? '');
    $city = (string) ($filters['city'] ?? '');
    $russianService = (string) ($filters['group'] ?? '') === '1';
    $selectedShips = collect(explode(',', (string) ($filters['ship'] ?? '')))
        ->map(fn ($id) => (int) $id)
        ->filter(fn (int $id) => $id > 0)
        ->values()
        ->all();
    $selectedShipSet = array_fill_keys($selectedShips, true);

    $shipNames = collect($ships)
        ->flatMap(fn (array $company) => $company['ships'] ?? [])
        ->mapWithKeys(fn (array $ship) => [(int) $ship['id'] => (string) $ship['name']]);
    $shipSummary = match (count($selectedShips)) {
        0 => 'Любой',
        1 => $shipNames[$selectedShips[0]] ?? ('Лайнер '.$selectedShips[0]),
        default => count($selectedShips).' '.trans_choice('лайнер|лайнера|лайнеров', count($selectedShips)),
    };

    $months = [];
    $cursor = now()->startOfMonth();
    for ($i = 0; $i < 12; $i++) {
        $months[$cursor->format('Y-m')] = $cursor->translatedFormat('F Y');
        $cursor = $cursor->copy()->addMonth();
    }

    $seaDestinations = [
        '' => 'Любое',
        'region-2' => 'Средиземное море',
        'region-219' => 'Турция',
        'region-217' => 'Греция',
        'region-207' => 'Канарские острова',
        'region-5' => 'Северная Европа',
        'region-13' => 'Карибский бассейн',
        'region-229' => 'Мексика и США',
        'region-213' => 'Центральная Америка / Панамский канал',
        'region-214' => 'Южная Америка',
        'region-8' => 'Азия (Китай, Япония, Ю. Корея)',
        'region-209' => 'Юго-Восточная Азия',
        'region-198' => 'Австралия / Новая Зеландия',
        'region-200' => 'Гавайи / Таити / Тихий океан',
        'region-231' => 'Галапагосские острова',
        'region-11' => 'Трансатлантические круизы',
        'region-199' => 'Арктика / Антарктика',
        'region-215' => 'Южная Африка и Мадагаскар',
        'region-220' => 'Египет',
        'region-230' => 'Кругосветное путешествие',
    ];
    $riverRuDestinations = [
        '' => 'Любое',
        'river-8' => 'Волга',
        'route-4' => 'Золотое кольцо',
        'route-7' => 'Карелия',
        'route-21' => 'Байкал',
        'route-22' => 'Енисей',
    ];
    $riverWorldDestinations = [
        '' => 'Любое',
        'river-96' => 'Нил',
    ];
    $destinations = match ($tab) {
        'river-ru' => $riverRuDestinations,
        'river-world' => $riverWorldDestinations,
        default => $seaDestinations,
    };

    $durations = [
        '' => 'Любая',
        '1-4' => '1–4 ночи',
        '5-8' => '5–8 ночей',
        '9-14' => '9–14 ночей',
        '15+' => '15+ ночей',
    ];

    $adultOptions = [];
    foreach ([1, 2, 3, 4, 5, 6] as $count) {
        $adultOptions[(string) $count] = $count.' '.($count === 1 ? 'взрослый' : 'взрослых');
    }

    $cityOptions = ['' => 'Любой'];
    foreach ($cities as $item) {
        $cityOptions[(string) $item['id']] = (string) $item['name'];
    }

    $monthOptions = ['' => 'Любой месяц'] + $months;

    $quick = [
        ['label' => 'Из Сочи', 'query' => ['type' => 'fromSochiAsOnMainSite']],
        ['label' => 'Китай → Япония', 'query' => ['type' => 'sea', 'country' => 90]],
        ['label' => 'Нил', 'query' => ['type' => 'river', 'river' => 96]],
        ['label' => 'Из Турции', 'query' => ['type' => 'sea', 'country' => 190]],
        ['label' => 'Русские группы', 'query' => ['group' => 1]],
        ['label' => 'Без визы', 'query' => ['route' => 107]],
        ['label' => 'Новый год', 'query' => ['from' => now()->month >= 11 ? now()->year.'-12-20' : (now()->year + 1).'-12-20', 'to' => now()->month >= 11 ? (now()->year + 1).'-01-10' : (now()->year + 2).'-01-10']],
    ];
@endphp

<div class="search-card cruise-search">
    <nav class="cruise-tabs" aria-label="Тип круиза">
        <a href="{{ route('cruises.index', ['type' => 'sea']) }}" @class(['is-active' => $tab === 'sea'])>Морские круизы</a>
        <a href="{{ route('cruises.index', ['type' => 'river']) }}" @class(['is-active' => $tab === 'river-ru'])>Речные по России</a>
        <a href="{{ route('cruises.index', ['type' => 'river', 'river' => 96]) }}" @class(['is-active' => $tab === 'river-world'])>Речные по миру</a>
    </nav>

    <form class="cruise-search-form" method="get" action="{{ route('cruises.index') }}">
        @if ($tab === 'sea')
            <input type="hidden" name="type" value="sea">
        @elseif ($tab === 'river-world')
            <input type="hidden" name="type" value="river">
            @if ($destination === '' || str_starts_with($destination, 'river-96'))
                <input type="hidden" name="river" value="96">
            @endif
        @else
            <input type="hidden" name="type" value="river">
        @endif

        <div class="cruise-fields">
            @foreach ([
                ['name' => 'destination', 'label' => 'Направление', 'value' => $destination, 'options' => $destinations],
                ['name' => 'city', 'label' => 'Порт отправления', 'value' => $city, 'options' => $cityOptions],
                ['name' => 'month', 'label' => 'Когда', 'value' => $month, 'options' => $monthOptions],
                ['name' => 'nights', 'label' => 'Длительность', 'value' => $nights, 'options' => $durations],
            ] as $field)
                <div class="cruise-field" data-cruise-dropdown data-cruise-select>
                    <span class="cruise-field-label">{{ $field['label'] }}</span>
                    <input type="hidden" name="{{ $field['name'] }}" value="{{ $field['value'] }}" data-cruise-value>
                    <button
                        type="button"
                        class="cruise-field-trigger"
                        data-cruise-trigger
                        aria-haspopup="listbox"
                        aria-expanded="false"
                    >
                        <span data-cruise-summary>{{ $field['options'][$field['value']] ?? ($field['options'][''] ?? '') }}</span>
                    </button>
                    <div class="cruise-field-menu" data-cruise-menu hidden role="listbox">
                        @foreach ($field['options'] as $value => $label)
                            <button
                                type="button"
                                class="cruise-field-option @if ((string) $field['value'] === (string) $value) is-selected @endif"
                                data-cruise-option
                                data-value="{{ $value }}"
                                role="option"
                                aria-selected="{{ (string) $field['value'] === (string) $value ? 'true' : 'false' }}"
                            >{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="cruise-field cruise-field--ships" data-cruise-dropdown data-ship-filter>
                <span class="cruise-field-label">Лайнер</span>
                <button
                    type="button"
                    class="cruise-field-trigger"
                    data-cruise-trigger
                    aria-haspopup="listbox"
                    aria-expanded="false"
                >
                    <span data-ship-summary>{{ $shipSummary }}</span>
                </button>
                <div class="cruise-field-menu cruise-ship-menu" data-cruise-menu hidden>
                    @forelse ($ships as $company)
                        @php
                            $companyShipIds = collect($company['ships'])->pluck('id')->map(fn ($id) => (int) $id)->all();
                            $selectedCount = collect($companyShipIds)->filter(fn (int $id) => isset($selectedShipSet[$id]))->count();
                            $allSelected = $selectedCount > 0 && $selectedCount === count($companyShipIds);
                            $partialSelected = $selectedCount > 0 && ! $allSelected;
                        @endphp
                        <div class="cruise-ship-group" data-ship-group>
                            <label class="cruise-ship-company">
                                <input
                                    type="checkbox"
                                    data-ship-company
                                    @checked($allSelected)
                                    @if ($partialSelected) data-indeterminate="1" @endif
                                >
                                <span class="cruise-ship-company-name">{{ $company['name'] }}</span>
                                <span class="cruise-ship-count">{{ $company['count'] }}</span>
                            </label>
                            @foreach ($company['ships'] as $ship)
                                <label class="cruise-ship-item">
                                    <input
                                        type="checkbox"
                                        name="ship[]"
                                        value="{{ $ship['id'] }}"
                                        data-ship-item
                                        data-ship-name="{{ $ship['name'] }}"
                                        @checked(isset($selectedShipSet[(int) $ship['id']]))
                                    >
                                    <span>{{ $ship['name'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    @empty
                        <p class="cruise-ship-empty">Список лайнеров временно недоступен</p>
                    @endforelse
                </div>
            </div>

            <div class="cruise-field" data-cruise-dropdown data-cruise-select>
                <span class="cruise-field-label">Гости</span>
                <input type="hidden" name="adults" value="{{ $adults }}" data-cruise-value>
                <button
                    type="button"
                    class="cruise-field-trigger"
                    data-cruise-trigger
                    aria-haspopup="listbox"
                    aria-expanded="false"
                >
                    <span data-cruise-summary>{{ $adultOptions[$adults] ?? $adultOptions['2'] }}</span>
                </button>
                <div class="cruise-field-menu" data-cruise-menu hidden role="listbox">
                    @foreach ($adultOptions as $value => $label)
                        <button
                            type="button"
                            class="cruise-field-option @if ($adults === (string) $value) is-selected @endif"
                            data-cruise-option
                            data-value="{{ $value }}"
                            role="option"
                            aria-selected="{{ $adults === (string) $value ? 'true' : 'false' }}"
                        >{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="cruise-fields-spacer" aria-hidden="true"></div>

            <button class="cruise-search-submit" type="submit">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M16 16l4.5 4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span>Найти круиз</span>
            </button>
        </div>

        <div class="cruise-quick">
            <span class="cruise-quick-label">Быстрый выбор:</span>
            <div class="cruise-quick-list">
                @foreach ($quick as $chip)
                    <a class="cruise-chip" href="{{ route('cruises.index', $chip['query']) }}">{{ $chip['label'] }}</a>
                    @if ($chip['label'] === 'Русские группы')
                        <label class="cruise-chip is-check">
                            <input type="checkbox" name="group" value="1" @checked($russianService) onchange="this.form.requestSubmit()">
                            <span>Русский сервис</span>
                        </label>
                    @endif
                @endforeach
            </div>
        </div>
    </form>

    @include('partials.tourvisor-callback', ['context' => 'круиза'])
</div>

<script>
(() => {
    const dropdowns = [...document.querySelectorAll('[data-cruise-dropdown]')];
    if (dropdowns.length === 0) return;

    const setOpen = (root, open) => {
        const trigger = root.querySelector('[data-cruise-trigger]');
        const menu = root.querySelector('[data-cruise-menu]');
        if (!trigger || !menu) return;
        root.classList.toggle('is-open', open);
        menu.hidden = !open;
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    const closeAll = (except = null) => {
        dropdowns.forEach((root) => {
            if (root !== except) setOpen(root, false);
        });
    };

    dropdowns.forEach((root) => {
        const trigger = root.querySelector('[data-cruise-trigger]');
        const menu = root.querySelector('[data-cruise-menu]');
        if (!trigger || !menu) return;

        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            const willOpen = menu.hidden;
            closeAll(root);
            setOpen(root, willOpen);
        });

        if (!root.hasAttribute('data-cruise-select')) return;

        const valueInput = root.querySelector('[data-cruise-value]');
        const summary = root.querySelector('[data-cruise-summary]');
        menu.addEventListener('click', (event) => {
            const option = event.target.closest('[data-cruise-option]');
            if (!option || !menu.contains(option)) return;
            event.preventDefault();

            const value = option.dataset.value ?? '';
            const label = option.textContent.trim();
            if (valueInput) valueInput.value = value;
            if (summary) summary.textContent = label;

            menu.querySelectorAll('[data-cruise-option]').forEach((item) => {
                const selected = item === option;
                item.classList.toggle('is-selected', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });

            setOpen(root, false);
        });
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-cruise-dropdown]')) return;
        closeAll();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const open = dropdowns.find((root) => root.classList.contains('is-open'));
        if (!open) return;
        setOpen(open, false);
        open.querySelector('[data-cruise-trigger]')?.focus();
    });

    const shipRoot = document.querySelector('[data-ship-filter]');
    if (!shipRoot) return;

    const summary = shipRoot.querySelector('[data-ship-summary]');
    if (!summary) return;

    const plural = (count) => {
        const mod10 = count % 10;
        const mod100 = count % 100;
        if (mod10 === 1 && mod100 !== 11) return 'лайнер';
        if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return 'лайнера';
        return 'лайнеров';
    };

    const syncCompany = (group) => {
        const company = group.querySelector('[data-ship-company]');
        const items = [...group.querySelectorAll('[data-ship-item]')];
        if (!company || items.length === 0) return;
        const checked = items.filter((item) => item.checked).length;
        company.checked = checked === items.length;
        company.indeterminate = checked > 0 && checked < items.length;
    };

    const syncSummary = () => {
        const checked = [...shipRoot.querySelectorAll('[data-ship-item]:checked')];
        if (checked.length === 0) {
            summary.textContent = 'Любой';
            return;
        }
        if (checked.length === 1) {
            summary.textContent = checked[0].dataset.shipName || '1 лайнер';
            return;
        }
        summary.textContent = `${checked.length} ${plural(checked.length)}`;
    };

    shipRoot.querySelectorAll('[data-ship-group]').forEach((group) => {
        const company = group.querySelector('[data-ship-company]');
        if (company?.dataset.indeterminate === '1') {
            company.indeterminate = true;
        }
        syncCompany(group);
    });
    syncSummary();

    shipRoot.addEventListener('change', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement)) return;

        const group = target.closest('[data-ship-group]');
        if (!group) return;

        if (target.matches('[data-ship-company]')) {
            group.querySelectorAll('[data-ship-item]').forEach((item) => {
                item.checked = target.checked;
            });
            target.indeterminate = false;
        } else if (target.matches('[data-ship-item]')) {
            syncCompany(group);
        }

        syncSummary();
    });
})();
</script>
