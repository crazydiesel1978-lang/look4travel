<footer class="site-footer">
    <div class="wrap footer-grid">
        <div>
            <a class="footer-logo" href="/">
                <img src="{{ $settings->logoUrl() }}" alt="Look4travel">
            </a>
            @if ($settings->footerHtml())
                <div class="footer-text">{!! $settings->footerHtml() !!}</div>
            @endif
        </div>

        @foreach ($footerMenu->groupBy(fn ($item) => $item->group_label ?: 'Меню') as $title => $items)
            <div>
                <p class="footer-title">{{ $title }}</p>
                <ul class="footer-links">
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item->href() }}" @if($item->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif>{{ $item->label }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        @if ($settings->phone || $settings->email || $settings->address)
            <div>
                <p class="footer-title">Контакты</p>
                <ul class="footer-links">
                    @if ($settings->phone)
                        <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $settings->phone) }}">{{ $settings->phone }}</a></li>
                    @endif
                    @if ($settings->email)
                        <li><a href="mailto:{{ $settings->email }}">{{ $settings->email }}</a></li>
                    @endif
                    @if ($settings->address)
                        <li>{{ $settings->address }}</li>
                    @endif
                </ul>
            </div>
        @endif
    </div>
    <div class="copyright">
        <div class="wrap copyright-row">
            <span>{{ $settings->copyright ?: '© '.date('Y').' Look4travel' }}</span>
            <span class="copyright-links">
                <a href="{{ url('/politika-konfidentsialnosti') }}">Политика конфиденциальности</a>
                <a href="{{ url('/politika-konfidentsialnosti#cookies') }}">Cookie</a>
                <a href="{{ url('/contract-offer') }}">Договор оферты</a>
            </span>
        </div>
    </div>
</footer>
