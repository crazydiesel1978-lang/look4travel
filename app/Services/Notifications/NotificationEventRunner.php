<?php

namespace App\Services\Notifications;

use App\Mail\NotificationEventMail;
use App\Models\MagTravelOrder;
use App\Models\NotificationDispatch;
use App\Models\NotificationRule;
use App\Models\NotificationUnsubscribe;
use App\Services\Mail\MailSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Throwable;

class NotificationEventRunner
{
    public function __construct(
        private NotificationTemplate $template,
        private MailSettings $mailSettings,
        private ManagerSignatureResolver $managers,
    ) {}

    /**
     * Queue event emails for later paced sending (1/min via sendNextQueued).
     *
     * @return array{queued: int, failed: int, skipped: int, sent: int}
     */
    public function run(?Carbon $on = null): array
    {
        $on ??= now('Europe/Moscow')->startOfDay();
        $stats = ['queued' => 0, 'failed' => 0, 'skipped' => 0, 'sent' => 0];

        $rules = NotificationRule::query()
            ->where('is_active', true)
            ->where('channel', 'email')
            ->where('event_type', '!=', NotificationRule::TYPE_ALL_WITH_EMAIL)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        foreach ($rules as $rule) {
            foreach ($this->candidates($rule, $on) as $order) {
                $result = $this->queueEvent($rule, $order, $on);
                $stats[$result]++;
            }
        }

        return $stats;
    }

    /**
     * Queue one email per unique tourist address for a broadcast rule.
     *
     * @return array{queued: int, skipped: int, campaign_id: string}
     */
    public function queueBroadcast(NotificationRule $rule): array
    {
        if (! $rule->isBroadcast()) {
            throw new \InvalidArgumentException('Правило не является массовой рассылкой.');
        }

        if (! $rule->is_active) {
            throw new \InvalidArgumentException('Правило выключено.');
        }

        $pending = NotificationDispatch::query()
            ->where('notification_rule_id', $rule->id)
            ->where('status', NotificationDispatch::STATUS_QUEUED)
            ->count();

        if ($pending > 0) {
            throw new \RuntimeException(
                "Уже есть очередь из {$pending} писем. Дождитесь завершения или отмените её."
            );
        }

        $campaignId = 'bc-'.$rule->id.'-'.now('Europe/Moscow')->format('YmdHis').'-'.Str::lower(Str::random(6));
        $on = now('Europe/Moscow')->startOfDay();
        $queued = 0;
        $skipped = 0;

        foreach ($this->uniqueEmailCandidates() as $order) {
            $email = strtolower(trim((string) $order->customer_email));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;

                continue;
            }

            if (NotificationUnsubscribe::isUnsubscribed($email)) {
                $skipped++;

                continue;
            }

            $dedupeKey = implode(':', [
                $rule->id,
                'broadcast',
                $campaignId,
                $email,
            ]);

            NotificationDispatch::query()->create([
                'notification_rule_id' => $rule->id,
                'mag_travel_order_id' => $order->id,
                'mag_id' => $order->mag_id,
                'recipient_email' => $email,
                'recipient_phone' => $order->customer_phone,
                'recipient_name' => $order->tourist_name,
                'status' => NotificationDispatch::STATUS_QUEUED,
                'dedupe_key' => $dedupeKey,
                'campaign_id' => $campaignId,
                'queue_position' => $this->nextQueuePosition(),
                'trigger_on' => $on->toDateString(),
                'context' => [
                    'event_type' => $rule->event_type,
                    'rate_limit' => '1_per_minute',
                ],
            ]);

            $queued++;
        }

        return [
            'queued' => $queued,
            'skipped' => $skipped,
            'campaign_id' => $campaignId,
        ];
    }

    /**
     * Send the next queued email — event or broadcast (call once per minute).
     *
     * @return array{sent: int, failed: int, skipped: int, remaining: int}
     */
    public function sendNextQueued(): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'remaining' => 0];

        /** @var NotificationDispatch|null $dispatch */
        $dispatch = DB::transaction(function () {
            $row = NotificationDispatch::query()
                ->where('status', NotificationDispatch::STATUS_QUEUED)
                ->orderBy('queue_position')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $row) {
                return null;
            }

            // Claim so overlapping cron ticks cannot double-send.
            $row->update([
                'status' => NotificationDispatch::STATUS_SENDING,
            ]);

            return $row->fresh();
        });

        if (! $dispatch) {
            return $stats;
        }

        $rule = $dispatch->rule;
        if (! $rule || ! $rule->is_active) {
            $dispatch->update([
                'status' => NotificationDispatch::STATUS_SKIPPED,
                'error_message' => 'Правило недоступно для отправки',
            ]);
            $stats['skipped'] = 1;
            $stats['remaining'] = $this->queuedRemaining();

            return $stats;
        }

        $isBroadcast = $rule->isBroadcast();
        $email = strtolower(trim((string) $dispatch->recipient_email));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $dispatch->update([
                'status' => NotificationDispatch::STATUS_SKIPPED,
                'error_message' => 'Адрес некорректен',
            ]);
            $stats['skipped'] = 1;
            $stats['remaining'] = $this->queuedRemaining();

            return $stats;
        }

        // Unsubscribe applies to mass mail only — transactional event emails still go out.
        if ($isBroadcast && NotificationUnsubscribe::isUnsubscribed($email)) {
            $dispatch->update([
                'status' => NotificationDispatch::STATUS_SKIPPED,
                'error_message' => 'Адрес отписан',
            ]);
            $stats['skipped'] = 1;
            $stats['remaining'] = $this->queuedRemaining();

            return $stats;
        }

        $order = $dispatch->order ?: MagTravelOrder::query()->find($dispatch->mag_travel_order_id);
        if (! $order) {
            $order = $this->template->sampleOrder($email);
            $order->tourist_name = $dispatch->recipient_name ?: 'гость';
            $order->customer_email = $email;
            $order->customer_phone = $dispatch->recipient_phone;
            $order->mag_id = (int) ($dispatch->mag_id ?: 0);
        }

        $subject = $this->template->render($rule->email_subject, $order);
        $html = $this->template->render($rule->email_body, $order);
        $manager = $this->managers->forOrder($order);
        $unsubscribeUrl = $isBroadcast ? $this->unsubscribeUrl($email) : null;
        $trackingToken = $dispatch->tracking_token ?: NotificationDispatch::makeTrackingToken();
        $openPixelUrl = route('notifications.open', ['token' => $trackingToken]);
        $fullHtml = $this->renderStoredEmail($rule, $subject, $html, $manager, $unsubscribeUrl, $isBroadcast, null);

        try {
            $this->mailSettings->apply();
            Mail::to($email)->send(new NotificationEventMail(
                $rule,
                $subject,
                $html,
                $manager,
                $unsubscribeUrl,
                isBroadcast: $isBroadcast,
                openPixelUrl: $openPixelUrl,
            ));

            $dispatch->update([
                'status' => NotificationDispatch::STATUS_SENT,
                'error_message' => null,
                'sent_at' => now(),
                'tracking_token' => $trackingToken,
                'rendered_subject' => $subject,
                'rendered_html' => $fullHtml,
                'context' => array_merge($dispatch->context ?? [], [
                    'subject' => $subject,
                    'manager' => $manager['name'] ?? null,
                    'manager_mag_name' => $manager['mag_name'] ?? null,
                ]),
            ]);

            $stats['sent'] = 1;
        } catch (Throwable $exception) {
            Log::error('notification.queued.failed', [
                'dispatch_id' => $dispatch->id,
                'rule_id' => $rule->id,
                'email' => $email,
                'broadcast' => $isBroadcast,
                'message' => $exception->getMessage(),
            ]);

            $dispatch->update([
                'status' => NotificationDispatch::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
                'rendered_subject' => $subject,
                'rendered_html' => $fullHtml,
            ]);

            $stats['failed'] = 1;
        }

        $stats['remaining'] = $this->queuedRemaining();

        return $stats;
    }

    public function cancelQueued(?NotificationRule $rule = null): int
    {
        $query = NotificationDispatch::query()
            ->where('status', NotificationDispatch::STATUS_QUEUED);

        if ($rule) {
            $query->where('notification_rule_id', $rule->id);
        }

        return $query->update([
            'status' => NotificationDispatch::STATUS_SKIPPED,
            'error_message' => 'Очередь отменена вручную',
        ]);
    }

    public function queuedRemaining(?NotificationRule $rule = null): int
    {
        $query = NotificationDispatch::query()
            ->where('status', NotificationDispatch::STATUS_QUEUED);

        if ($rule) {
            $query->where('notification_rule_id', $rule->id);
        }

        return $query->count();
    }

    public function unsubscribeUrl(string $email): string
    {
        return URL::signedRoute('notifications.unsubscribe', [
            'email' => strtolower(trim($email)),
        ]);
    }

    /**
     * @return Collection<int, MagTravelOrder>
     */
    private function uniqueEmailCandidates(): Collection
    {
        $orders = MagTravelOrder::query()
            ->whereNotNull('customer_email')
            ->where('customer_email', '!=', '')
            ->orderByDesc('id')
            ->get();

        $unique = collect();
        $seen = [];

        foreach ($orders as $order) {
            $email = strtolower(trim((string) $order->customer_email));
            if ($email === '' || isset($seen[$email])) {
                continue;
            }

            $seen[$email] = true;
            $unique->push($order);
        }

        return $unique;
    }

    /**
     * @return Collection<int, MagTravelOrder>
     */
    private function candidates(NotificationRule $rule, Carbon $on): Collection
    {
        $offset = (int) $rule->offset_days;

        return match ($rule->event_type) {
            NotificationRule::TYPE_TOUR_START => MagTravelOrder::query()
                ->whereDate('check_in_on', $on->copy()->subDays($offset)->toDateString())
                ->whereNotNull('customer_email')
                ->get(),
            NotificationRule::TYPE_TOUR_END => MagTravelOrder::query()
                ->whereDate('check_out_on', $on->copy()->subDays($offset)->toDateString())
                ->whereNotNull('customer_email')
                ->get(),
            NotificationRule::TYPE_PAYMENT => MagTravelOrder::query()
                ->whereDate('last_pay_on', $on->copy()->subDays($offset)->toDateString())
                ->where('tourist_paid_amount', '>', 0)
                ->whereNotNull('customer_email')
                ->get(),
            NotificationRule::TYPE_PASSPORT_EXPIRY => MagTravelOrder::query()
                ->whereDate('passport_expires_on', $on->copy()->subDays($offset)->toDateString())
                ->whereNotNull('customer_email')
                ->get(),
            NotificationRule::TYPE_BIRTHDAY => $this->birthdayCandidates($on, $offset),
            default => collect(),
        };
    }

    /**
     * @return Collection<int, MagTravelOrder>
     */
    private function birthdayCandidates(Carbon $on, int $offset): Collection
    {
        $target = $on->copy()->subDays($offset);
        $month = (int) $target->format('m');
        $day = (int) $target->format('d');

        return MagTravelOrder::query()
            ->whereNotNull('customer_birth_on')
            ->whereNotNull('customer_email')
            ->whereMonth('customer_birth_on', $month)
            ->whereDay('customer_birth_on', $day)
            ->get();
    }

    private function queueEvent(NotificationRule $rule, MagTravelOrder $order, Carbon $on): string
    {
        $email = strtolower(trim((string) $order->customer_email));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'skipped';
        }

        $dedupeKey = implode(':', [
            $rule->id,
            $order->mag_id,
            $rule->event_type,
            $on->toDateString(),
        ]);

        if (NotificationDispatch::query()->where('dedupe_key', $dedupeKey)->exists()) {
            return 'skipped';
        }

        NotificationDispatch::query()->create([
            'notification_rule_id' => $rule->id,
            'mag_travel_order_id' => $order->id,
            'mag_id' => $order->mag_id,
            'recipient_email' => $email,
            'recipient_phone' => $order->customer_phone,
            'recipient_name' => $order->greetingName(),
            'status' => NotificationDispatch::STATUS_QUEUED,
            'dedupe_key' => $dedupeKey,
            'queue_position' => $this->nextQueuePosition(),
            'trigger_on' => $on->toDateString(),
            'tracking_token' => NotificationDispatch::makeTrackingToken(),
            'context' => [
                'event_type' => $rule->event_type,
                'offset_days' => $rule->offset_days,
                'rate_limit' => '1_per_minute',
            ],
        ]);

        return 'queued';
    }

    private function nextQueuePosition(): int
    {
        $max = (int) NotificationDispatch::query()
            ->whereIn('status', [
                NotificationDispatch::STATUS_QUEUED,
                NotificationDispatch::STATUS_SENDING,
            ])
            ->max('queue_position');

        return $max + 1;
    }

    /**
     * @param  array{name?: string, title?: ?string, email?: ?string, phone?: ?string, photo_url?: ?string, mag_name?: ?string}|null  $manager
     */
    private function renderStoredEmail(
        NotificationRule $rule,
        string $subject,
        string $html,
        ?array $manager,
        ?string $unsubscribeUrl,
        bool $isBroadcast,
        ?string $openPixelUrl = null,
    ): string {
        return view('mail.notification-event', [
            'html' => $html,
            'subject' => $subject,
            'manager' => $manager,
            'unsubscribeUrl' => $unsubscribeUrl,
            'isBroadcast' => $isBroadcast,
            'openPixelUrl' => $openPixelUrl,
        ])->render();
    }
}
