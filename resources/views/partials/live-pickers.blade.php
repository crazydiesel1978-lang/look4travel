@php
    $live = app(\App\Services\Metrika\LivePickersEstimator::class)->current();
@endphp

<p class="live-pickers" data-live-pickers aria-live="polite">
    <span class="live-pickers-dot" aria-hidden="true"></span>
    <span data-live-pickers-text>{!! $live['html'] !!}</span>
</p>

@once
    @push('scripts')
        <script>
            (() => {
                const nodes = [...document.querySelectorAll('[data-live-pickers]')];
                if (! nodes.length) return;

                const endpoint = @json(route('live-pickers'));

                const apply = (payload) => {
                    if (! payload?.html) return;
                    nodes.forEach((node) => {
                        const text = node.querySelector('[data-live-pickers-text]');
                        if (text) text.innerHTML = payload.html;
                    });
                };

                const tick = async () => {
                    try {
                        const response = await fetch(endpoint, {
                            headers: { 'Accept': 'application/json' },
                            credentials: 'same-origin',
                        });
                        if (! response.ok) return;
                        apply(await response.json());
                    } catch (error) {}
                };

                setInterval(tick, 75000);
            })();
        </script>
    @endpush
@endonce
