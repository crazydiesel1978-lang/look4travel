<header class="site-header">
    <div class="header-accent"></div>

    <div class="header-shell wrap">
        <div class="header-main">
            <a class="logo" href="/">
                <img src="{{ $settings->logoUrl() }}" alt="Look4travel">
            </a>

            <div class="header-aside">
                <div class="header-socials" aria-label="Соцсети">
                    <a href="https://vk.ru/look4travel" target="_blank" rel="noopener noreferrer" aria-label="ВКонтакте" title="VK">
                        <svg viewBox="0 0 100 100" aria-hidden="true"><path fill="currentColor" d="M53.7512 76.4147C25.0516 76.4147 8.68207 56.7395 8 24H22.376C22.8482 48.03 33.4463 58.2086 41.8411 60.3073V24H55.3782V44.7245C63.668 43.8326 72.3765 34.3885 75.3146 24H88.8514C86.5954 36.802 77.1513 46.2461 70.4355 50.1287C77.1513 53.2767 87.9076 61.5141 92 76.4147H77.0988C73.8983 66.446 65.9241 58.7333 55.3782 57.684V76.4147H53.7512Z"/></svg>
                    </a>
                    <a href="https://t.me/look4travel" target="_blank" rel="noopener noreferrer" aria-label="Telegram" title="Telegram">
                        <svg viewBox="0 0 100 100" aria-hidden="true"><path fill="currentColor" d="M83.1797 17.5886C83.1797 17.5886 90.5802 14.7028 89.9635 21.711C89.758 24.5968 87.9079 34.6968 86.4688 45.6214L81.5351 77.9827C81.5351 77.9827 81.124 82.7235 77.4237 83.548C73.7233 84.3724 68.173 80.6623 67.145 79.8378C66.3227 79.2195 51.7273 69.9438 46.5878 65.4092C45.1488 64.1724 43.5042 61.6989 46.7934 58.8132L68.3785 38.201C70.8454 35.7274 73.3122 29.956 63.0336 36.9642L34.2535 56.5459C34.2535 56.5459 30.9644 58.6071 24.7973 56.752L11.4351 52.6295C11.4351 52.6295 6.50135 49.5377 14.9298 46.4457C35.4871 36.7579 60.7724 26.864 83.1797 17.5886Z"/></svg>
                    </a>
                    <a href="https://max.ru/id9723099365_biz" target="_blank" rel="noopener noreferrer" aria-label="MAX" title="MAX">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="currentColor" d="M24.9847 42.4886C21.2393 42.4886 19.4988 41.9418 16.4733 39.7547C14.5595 42.2152 8.49945 44.138 8.23518 40.8483C8.23518 38.3787 7.6884 36.2918 7.06872 34.0136C6.33058 31.2068 5.49219 28.0811 5.49219 23.5519C5.49219 12.7349 14.3682 4.59703 24.8845 4.59703C35.4099 4.59703 43.6571 13.1359 43.6571 23.6522C43.6925 34.0059 35.3383 42.4334 24.9847 42.4886ZM25.1397 13.9469C20.0182 13.6826 16.0267 17.2276 15.1428 22.7864C14.4137 27.3885 15.7078 32.9929 16.8104 33.2845C17.339 33.4121 18.6695 32.3368 19.4988 31.5075C20.87 32.4548 22.4668 33.0238 24.1281 33.157C29.4348 33.4122 33.9692 29.3722 34.3255 24.0714C34.5329 18.7593 30.4471 14.26 25.1397 13.956L25.1397 13.9469Z"/></svg>
                    </a>
                </div>

                <div class="header-contacts">
                    <a class="header-phone" href="tel:+79165518349">+7 916 551 83 49</a>
                    <a class="header-mail" href="mailto:order@look4travel.ru">order@look4travel.ru</a>
                </div>

                <a class="header-tg" href="https://t.me/look4travel" target="_blank" rel="noopener noreferrer" title="Подписаться на канал">
                    <svg viewBox="0 0 100 100" aria-hidden="true"><path fill="currentColor" d="M83.1797 17.5886C83.1797 17.5886 90.5802 14.7028 89.9635 21.711C89.758 24.5968 87.9079 34.6968 86.4688 45.6214L81.5351 77.9827C81.5351 77.9827 81.124 82.7235 77.4237 83.548C73.7233 84.3724 68.173 80.6623 67.145 79.8378C66.3227 79.2195 51.7273 69.9438 46.5878 65.4092C45.1488 64.1724 43.5042 61.6989 46.7934 58.8132L68.3785 38.201C70.8454 35.7274 73.3122 29.956 63.0336 36.9642L34.2535 56.5459C34.2535 56.5459 30.9644 58.6071 24.7973 56.752L11.4351 52.6295C11.4351 52.6295 6.50135 49.5377 14.9298 46.4457C35.4871 36.7579 60.7724 26.864 83.1797 17.5886Z"/></svg>
                    <span class="header-tg-full">Подписаться на канал</span>
                    <span class="header-tg-short">Канал</span>
                </a>
            </div>

            <input id="nav-toggle" class="nav-toggle" type="checkbox">
            <label class="nav-burger" for="nav-toggle" aria-label="Меню"><span></span></label>
        </div>

        <nav class="nav">
            @foreach ($headerMenu as $item)
                <a href="{{ $item->href() }}" @class(['is-active' => $item->isCurrent()]) @if($item->open_in_new_tab) target="_blank" rel="noopener noreferrer" @endif>{{ $item->label }}</a>
            @endforeach
        </nav>
    </div>
</header>
