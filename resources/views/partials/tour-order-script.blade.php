<script>
    (() => {
        const dialog = document.querySelector('#tour-order-dialog');
        const form = dialog?.querySelector('[data-tour-order-form]');
        if (! dialog || ! form) return;

        const heading = dialog.querySelector('[data-tour-order-heading]');
        const titleNode = dialog.querySelector('[data-tour-order-title]');
        const ticketInput = form.querySelector('[data-tour-order-ticket]');
        const ticketLabel = dialog.querySelector('[data-tour-order-ticket-label]');
        const status = dialog.querySelector('[data-tour-order-status]');
        const submit = dialog.querySelector('[data-tour-order-submit]');
        let orderUrl = '';

        const showStatus = (text, ok) => {
            status.hidden = ! text;
            status.textContent = text || '';
            status.classList.toggle('is-ok', Boolean(ok));
            status.classList.toggle('is-error', Boolean(text) && ! ok);
        };

        const openOrder = (button) => {
            orderUrl = button.dataset.orderUrl || '';
            heading.textContent = button.dataset.orderHeading || 'Заказать';
            titleNode.textContent = button.dataset.tourTitle || '';
            form.reset();

            const ticket = (button.dataset.ticket || '').trim();
            if (ticketInput) {
                ticketInput.value = ticket;
            }
            if (ticketLabel) {
                ticketLabel.hidden = ! ticket;
                ticketLabel.textContent = ticket ? ('Билет: ' + ticket) : '';
            }

            if (button.dataset.prefillComment) {
                const comment = form.querySelector('[name="comment"]');
                if (comment) comment.value = button.dataset.prefillComment;
            }
            showStatus('', false);
            submit.disabled = false;
            dialog.showModal();
        };

        document.addEventListener('click', (event) => {
            const open = event.target.closest('[data-tour-order-open]');
            if (open) {
                event.preventDefault();
                openOrder(open);
                return;
            }

            if (event.target.closest('[data-tour-order-close]') || event.target === dialog) {
                dialog.close();
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (! orderUrl) return;

            showStatus('', false);
            submit.disabled = true;

            try {
                const response = await fetch(orderUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const payload = await response.json().catch(() => ({}));

                if (! response.ok) {
                    const errors = payload.errors ? Object.values(payload.errors).flat().join(' ') : '';
                    throw new Error(errors || payload.message || 'Не удалось отправить заявку.');
                }

                showStatus(payload.message || 'Заявка отправлена.', true);
                form.reset();
                setTimeout(() => dialog.close(), 1400);
            } catch (error) {
                showStatus(error.message || 'Не удалось отправить заявку.', false);
            } finally {
                submit.disabled = false;
            }
        });
    })();
</script>
