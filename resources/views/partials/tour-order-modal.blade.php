<dialog class="tour-order-dialog" id="tour-order-dialog" aria-labelledby="tour-order-title">
    <form class="tour-order-form" method="post" data-tour-order-form>
        @csrf
        <input type="hidden" name="ticket" value="" data-tour-order-ticket>
        <div class="tour-order-head">
            <div>
                <p class="eyebrow">Заявка</p>
                <h2 id="tour-order-title" data-tour-order-heading>Заказать</h2>
                <p class="tour-order-tour" data-tour-order-title></p>
                <p class="tour-order-ticket" data-tour-order-ticket-label hidden></p>
            </div>
            <button class="tour-order-close" type="button" data-tour-order-close aria-label="Закрыть">×</button>
        </div>

        <label>
            <span>Имя</span>
            <input type="text" name="name" autocomplete="name" required maxlength="120" placeholder="Как к вам обращаться">
        </label>
        <label>
            <span>Телефон</span>
            <input type="tel" name="phone" autocomplete="tel" required maxlength="40" placeholder="+7 …">
        </label>
        <label>
            <span>Почта</span>
            <input type="email" name="email" autocomplete="email" required maxlength="180" placeholder="name@example.com">
        </label>
        <label>
            <span>Количество человек</span>
            <input type="number" name="guests" min="1" max="50" step="1" required value="2" placeholder="2">
        </label>
        <label>
            <span>Комментарий</span>
            <textarea name="comment" rows="3" maxlength="2000" placeholder="Пожелания к датам, размещению и другие детали"></textarea>
        </label>

        <p class="tour-order-status" data-tour-order-status hidden></p>

        <div class="tour-order-actions">
            <button class="tour-order-submit" type="submit" data-tour-order-submit>Отправить заявку</button>
            <button class="tour-order-cancel" type="button" data-tour-order-close>Отмена</button>
        </div>
    </form>
</dialog>
