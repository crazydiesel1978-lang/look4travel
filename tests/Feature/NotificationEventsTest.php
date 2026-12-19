<?php

namespace Tests\Feature;

use App\Mail\NotificationEventMail;
use App\Models\MagTravelOrder;
use App\Models\Manager;
use App\Models\NotificationDispatch;
use App\Models\NotificationRule;
use App\Services\Notifications\ManagerSignatureResolver;
use App\Services\Notifications\NotificationEventRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationEventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_tour_end_rule_sends_email_with_offset(): void
    {
        Mail::fake();

        NotificationRule::query()->update(['is_active' => false]);

        $rule = NotificationRule::query()->create([
            'name' => 'После возвращения тест',
            'event_type' => NotificationRule::TYPE_TOUR_END,
            'offset_days' => 1,
            'is_active' => true,
            'channel' => 'email',
            'email_subject' => 'Как отдых, {{name}}?',
            'email_body' => '<p>Здравствуйте, {{name}}! Выезд был {{check_out}}.</p>',
            'sort' => 1,
        ]);

        MagTravelOrder::query()->create([
            'mag_id' => 10001,
            'agreement_code' => 'A-1',
            'tourist_name' => 'Иванов И. И.',
            'customer_email' => 'ivan@example.com',
            'customer_phone' => '79001234567',
            'manager_name' => 'Маркова Ю. П.',
            'check_in_on' => '2026-11-20',
            'check_out_on' => '2026-12-01',
            'status_name' => 'OK',
            'tourist_amount' => 1000,
            'operator_amount' => 800,
            'planned_profit' => 200,
            'fact_profit' => 200,
            'customer_first_name' => 'ИВАН',
            'customer_middle_name' => 'ИВАНОВИЧ',
            'payload' => [
                'CustomerName' => 'ИВАНОВ',
                'CustomerFirstName' => 'ИВАН',
            ],
        ]);

        $runner = app(NotificationEventRunner::class);
        $stats = $runner->run(Carbon::parse('2026-12-02', 'Europe/Moscow')->startOfDay());

        $this->assertSame(1, $stats['queued']);
        $this->assertSame(0, $stats['sent']);
        Mail::assertNothingSent();
        $this->assertDatabaseHas('notification_dispatches', [
            'notification_rule_id' => $rule->id,
            'mag_id' => 10001,
            'status' => NotificationDispatch::STATUS_QUEUED,
        ]);

        $send = $runner->sendNextQueued();
        $this->assertSame(1, $send['sent']);
        Mail::assertSent(NotificationEventMail::class, function (NotificationEventMail $mail): bool {
            return $mail->hasTo('ivan@example.com')
                && $mail->renderedSubject === 'Как отдых, Иван Иванович?'
                && str_contains($mail->renderedHtml, '01.12.2026')
                && is_array($mail->manager)
                && ($mail->manager['name'] ?? null) === 'Юлия Маркова'
                && ($mail->manager['mag_name'] ?? null) === 'Маркова Ю. П.';
        });
        $this->assertDatabaseHas('notification_dispatches', [
            'notification_rule_id' => $rule->id,
            'mag_id' => 10001,
            'status' => NotificationDispatch::STATUS_SENT,
            'rendered_subject' => 'Как отдых, Иван Иванович?',
        ]);
        $dispatch = NotificationDispatch::query()->where('mag_id', 10001)->first();
        $this->assertNotNull($dispatch?->rendered_html);
        $this->assertStringContainsString('Look4travel', (string) $dispatch->rendered_html);
        $this->assertSame('Юлия Маркова', data_get($dispatch->context, 'manager'));
        $this->assertSame('Маркова Ю. П.', data_get($dispatch->context, 'manager_mag_name'));
    }

    public function test_manager_signature_uses_booking_lead_manager_not_latest_order(): void
    {
        Manager::query()->updateOrCreate(
            ['mag_name' => 'Тестов Т. Т.'],
            [
                'display_name' => 'Тимур Тестов',
                'title' => 'Менеджер',
                'email' => 'timur@look4travel.ru',
                'is_active' => true,
                'sort' => 90,
            ],
        );
        Manager::query()->updateOrCreate(
            ['mag_name' => 'Ведущий В. В.'],
            [
                'display_name' => 'Вера Ведущая',
                'title' => 'Ведущий менеджер',
                'email' => 'vera@look4travel.ru',
                'is_active' => true,
                'sort' => 91,
            ],
        );

        MagTravelOrder::query()->create([
            'mag_id' => 30001,
            'agreement_code' => 'C-1',
            'tourist_name' => 'Петров П. П.',
            'customer_email' => 'petrov@example.com',
            'manager_name' => 'Тестов Т. Т.',
            'created_on' => '2025-01-01',
            'check_in_on' => '2025-02-01',
            'check_out_on' => '2025-02-10',
            'status_name' => 'OK',
        ]);

        $current = MagTravelOrder::query()->create([
            'mag_id' => 30002,
            'agreement_code' => 'C-2',
            'tourist_name' => 'Петров П. П.',
            'customer_email' => 'petrov@example.com',
            'manager_name' => 'Ведущий В. В.',
            'created_on' => '2024-01-01',
            'check_in_on' => '2024-02-01',
            'check_out_on' => '2024-02-10',
            'status_name' => 'OK',
        ]);

        $signature = app(ManagerSignatureResolver::class)->forOrder($current);

        $this->assertSame('Вера Ведущая', $signature['name']);
        $this->assertSame('Ведущий В. В.', $signature['mag_name']);
    }

    public function test_admin_notification_pages_are_available(): void
    {
        $this->actingAs(\App\Models\User::query()->first());

        $this->get('/admin/notification-rules')->assertOk();
        $this->get('/admin/notification-dispatches')->assertOk();
        $this->get('/admin/notification-unsubscribes')->assertOk();
    }

    public function test_notification_template_renders_sample_placeholders(): void
    {
        $template = app(\App\Services\Notifications\NotificationTemplate::class);
        $sample = $template->sampleOrder('demo@look4travel.ru');
        $html = $template->render('<p>{{name}} / {{check_out}} / {{email}}</p>', $sample);

        $this->assertStringContainsString('Иван Иванович', $html);
        $this->assertStringContainsString('demo@look4travel.ru', $html);
        $this->assertStringNotContainsString('{{name}}', $html);

        $mitrus = new MagTravelOrder([
            'tourist_name' => 'МИТРУС А. И.',
            'customer_first_name' => 'АННА',
            'customer_middle_name' => 'ИГОРЕВНА',
            'payload' => [
                'CustomerName' => 'МИТРУС',
                'CustomerFirstName' => 'АННА',
            ],
        ]);
        $this->assertSame('Анна Игоревна', $mitrus->greetingName());
    }

    public function test_broadcast_queues_unique_emails_and_sends_one_per_tick(): void
    {
        Mail::fake();

        NotificationRule::query()->update(['is_active' => false]);

        $rule = NotificationRule::query()->create([
            'name' => 'Всем с email',
            'event_type' => NotificationRule::TYPE_ALL_WITH_EMAIL,
            'offset_days' => 0,
            'is_active' => true,
            'channel' => 'email',
            'email_subject' => 'Новости для {{name}}',
            'email_body' => '<p>Здравствуйте, {{name}}!</p>',
            'sort' => 50,
        ]);

        MagTravelOrder::query()->create([
            'mag_id' => 20001,
            'agreement_code' => 'B-1',
            'tourist_name' => 'Первый',
            'customer_email' => 'one@example.com',
            'check_in_on' => '2026-01-01',
            'check_out_on' => '2026-01-10',
            'status_name' => 'OK',
        ]);
        MagTravelOrder::query()->create([
            'mag_id' => 20002,
            'agreement_code' => 'B-2',
            'tourist_name' => 'Дубль',
            'customer_email' => 'ONE@example.com',
            'check_in_on' => '2026-02-01',
            'check_out_on' => '2026-02-10',
            'status_name' => 'OK',
        ]);
        MagTravelOrder::query()->create([
            'mag_id' => 20003,
            'agreement_code' => 'B-3',
            'tourist_name' => 'Второй',
            'customer_email' => 'two@example.com',
            'check_in_on' => '2026-03-01',
            'check_out_on' => '2026-03-10',
            'status_name' => 'OK',
        ]);
        MagTravelOrder::query()->create([
            'mag_id' => 20004,
            'agreement_code' => 'B-4',
            'tourist_name' => 'Без почты',
            'customer_email' => null,
            'check_in_on' => '2026-04-01',
            'check_out_on' => '2026-04-10',
            'status_name' => 'OK',
        ]);

        \App\Models\NotificationUnsubscribe::unsubscribe('skip@example.com');
        MagTravelOrder::query()->create([
            'mag_id' => 20005,
            'agreement_code' => 'B-5',
            'tourist_name' => 'Отписан',
            'customer_email' => 'skip@example.com',
            'check_in_on' => '2026-05-01',
            'check_out_on' => '2026-05-10',
            'status_name' => 'OK',
        ]);

        $runner = app(NotificationEventRunner::class);

        $daily = $runner->run(Carbon::parse('2026-12-02', 'Europe/Moscow')->startOfDay());
        $this->assertSame(0, $daily['queued']);
        $this->assertSame(0, $daily['sent']);

        $queued = $runner->queueBroadcast($rule);
        $this->assertSame(2, $queued['queued']);
        $this->assertSame(1, $queued['skipped']);
        $this->assertSame(2, NotificationDispatch::query()->where('status', NotificationDispatch::STATUS_QUEUED)->count());

        $first = $runner->sendNextQueued();
        $this->assertSame(1, $first['sent']);
        $this->assertSame(1, $first['remaining']);
        Mail::assertSent(NotificationEventMail::class, 1);
        $this->assertTrue(
            NotificationDispatch::query()
                ->where('status', NotificationDispatch::STATUS_SENT)
                ->whereNotNull('rendered_html')
                ->exists()
        );

        $second = $runner->sendNextQueued();
        $this->assertSame(1, $second['sent']);
        $this->assertSame(0, $second['remaining']);
        Mail::assertSent(NotificationEventMail::class, 2);

        $third = $runner->sendNextQueued();
        $this->assertSame(0, $third['sent']);
        Mail::assertSent(NotificationEventMail::class, 2);
    }

    public function test_unsubscribe_signed_link_works(): void
    {
        $url = app(NotificationEventRunner::class)->unsubscribeUrl('guest@example.com');

        $this->get($url)->assertOk()->assertSee('отписались', false);
        $this->assertTrue(\App\Models\NotificationUnsubscribe::isUnsubscribed('guest@example.com'));
    }

    public function test_open_pixel_marks_dispatch_as_read(): void
    {
        $rule = NotificationRule::query()->firstOrFail();
        $dispatch = NotificationDispatch::query()->create([
            'notification_rule_id' => $rule->id,
            'mag_id' => 90001,
            'recipient_email' => 'reader@example.com',
            'recipient_name' => 'Reader',
            'status' => NotificationDispatch::STATUS_SENT,
            'dedupe_key' => 'open-pixel-test-'.uniqid(),
            'tracking_token' => '11111111-2222-3333-4444-555555555555',
            'sent_at' => now(),
        ]);

        $this->get(route('notifications.open', ['token' => $dispatch->tracking_token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/gif');

        $dispatch->refresh();
        $this->assertNotNull($dispatch->opened_at);
        $this->assertSame(1, $dispatch->open_count);

        $this->get(route('notifications.open', ['token' => $dispatch->tracking_token]))->assertOk();
        $this->assertSame(2, $dispatch->fresh()->open_count);
    }

    public function test_unsubscribe_marks_related_dispatches(): void
    {
        $rule = NotificationRule::query()->firstOrFail();
        $email = 'leave@example.com';
        $dispatch = NotificationDispatch::query()->create([
            'notification_rule_id' => $rule->id,
            'mag_id' => 90002,
            'recipient_email' => $email,
            'recipient_name' => 'Leave',
            'status' => NotificationDispatch::STATUS_SENT,
            'dedupe_key' => 'unsub-mark-test-'.uniqid(),
            'tracking_token' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
            'sent_at' => now(),
        ]);

        $url = app(NotificationEventRunner::class)->unsubscribeUrl($email);
        $this->get($url)->assertOk();

        $this->assertTrue(\App\Models\NotificationUnsubscribe::isUnsubscribed($email));
        $this->assertNotNull($dispatch->fresh()->unsubscribed_at);
    }

    public function test_pre_trip_rule_includes_country_memo_and_checklist_for_name_patronymic(): void
    {
        Mail::fake();

        NotificationRule::query()->update(['is_active' => false]);

        $rule = NotificationRule::query()->where('name', 'За 3 дня до заезда')->firstOrFail();
        $rule->update([
            'is_active' => true,
            'email_subject' => 'Скоро ваш тур, {{name}} — {{check_in}}',
            'email_body' => '<p>Здравствуйте, {{name}}!</p><p>Направление: {{country}}</p>{{country_memo}}{{before_trip}}',
        ]);

        MagTravelOrder::query()->create([
            'mag_id' => 10077,
            'agreement_code' => 'PRE-3',
            'tourist_name' => 'Петрова А. С.',
            'customer_email' => 'anna@example.com',
            'customer_phone' => '79007654321',
            'country' => 'Египет / Хургада',
            'manager_name' => 'Маркова Ю. П.',
            'check_in_on' => '2026-12-05',
            'check_out_on' => '2026-12-12',
            'status_name' => 'OK',
            'tourist_amount' => 1000,
            'operator_amount' => 800,
            'planned_profit' => 200,
            'fact_profit' => 200,
            'customer_first_name' => 'АННА',
            'customer_middle_name' => 'СЕРГЕЕВНА',
            'payload' => [
                'CustomerName' => 'ПЕТРОВА',
                'CustomerFirstName' => 'АННА',
            ],
        ]);

        $runner = app(NotificationEventRunner::class);
        $stats = $runner->run(Carbon::parse('2026-12-02', 'Europe/Moscow')->startOfDay());

        $this->assertSame(1, $stats['queued']);
        Mail::assertNothingSent();

        $send = $runner->sendNextQueued();
        $this->assertSame(1, $send['sent']);
        Mail::assertSent(NotificationEventMail::class, function (NotificationEventMail $mail): bool {
            return $mail->hasTo('anna@example.com')
                && $mail->renderedSubject === 'Скоро ваш тур, Анна Сергеевна — 05.12.2026'
                && str_contains($mail->renderedHtml, 'Анна Сергеевна')
                && str_contains($mail->renderedHtml, 'Памятка по стране: Египет')
                && str_contains($mail->renderedHtml, 'Что такое Sinai stamp')
                && str_contains($mail->renderedHtml, 'прилетаете в Шарм-эль-Шейх')
                && str_contains($mail->renderedHtml, 'Перед вылетом')
                && str_contains($mail->renderedHtml, '/poleznye-ssylki/egypt')
                && str_contains($mail->renderedHtml, '/poleznye-ssylki/pamyatka');
        });
    }

    public function test_dispatch_search_finds_client_by_surname_or_first_three_letters(): void
    {
        $rule = NotificationRule::query()->firstOrFail();

        NotificationDispatch::query()->create([
            'notification_rule_id' => $rule->id,
            'mag_id' => 50101,
            'recipient_email' => 'burtseva@example.com',
            'recipient_name' => 'БУРЦЕВА С. А.',
            'status' => NotificationDispatch::STATUS_QUEUED,
            'dedupe_key' => 'search-surname-'.uniqid(),
        ]);
        NotificationDispatch::query()->create([
            'notification_rule_id' => $rule->id,
            'mag_id' => 50102,
            'recipient_email' => 'other@example.com',
            'recipient_name' => 'Иванов И. И.',
            'status' => NotificationDispatch::STATUS_QUEUED,
            'dedupe_key' => 'search-other-'.uniqid(),
        ]);

        $byFull = NotificationDispatch::query()->searchClients('Бурцева')->pluck('recipient_email');
        $this->assertTrue($byFull->contains('burtseva@example.com'));
        $this->assertFalse($byFull->contains('other@example.com'));

        $byPrefix = NotificationDispatch::query()->searchClients('бур')->pluck('recipient_email');
        $this->assertTrue($byPrefix->contains('burtseva@example.com'));
        $this->assertFalse($byPrefix->contains('other@example.com'));

        $byEmail = NotificationDispatch::query()->searchClients('burtseva@')->pluck('recipient_email');
        $this->assertTrue($byEmail->contains('burtseva@example.com'));
    }

    public function test_event_emails_are_paced_one_per_send_tick(): void
    {
        Mail::fake();

        NotificationRule::query()->update(['is_active' => false]);

        NotificationRule::query()->create([
            'name' => 'За 3 дня тест pacing',
            'event_type' => NotificationRule::TYPE_TOUR_START,
            'offset_days' => -3,
            'is_active' => true,
            'channel' => 'email',
            'email_subject' => 'Скоро, {{name}}',
            'email_body' => '<p>{{name}}</p>',
            'sort' => 1,
        ]);

        MagTravelOrder::query()->create([
            'mag_id' => 40101,
            'agreement_code' => 'P-1',
            'tourist_name' => 'Первый',
            'customer_email' => 'pace1@example.com',
            'customer_first_name' => 'Ирина',
            'customer_middle_name' => 'Валерьевна',
            'check_in_on' => '2026-12-05',
            'check_out_on' => '2026-12-12',
            'status_name' => 'OK',
        ]);
        MagTravelOrder::query()->create([
            'mag_id' => 40102,
            'agreement_code' => 'P-2',
            'tourist_name' => 'Второй',
            'customer_email' => 'pace2@example.com',
            'customer_first_name' => 'Владислав',
            'customer_middle_name' => 'Аркадьевич',
            'check_in_on' => '2026-12-05',
            'check_out_on' => '2026-12-12',
            'status_name' => 'OK',
        ]);

        $runner = app(NotificationEventRunner::class);
        $queued = $runner->run(Carbon::parse('2026-12-02', 'Europe/Moscow')->startOfDay());

        $this->assertSame(2, $queued['queued']);
        $this->assertSame(2, NotificationDispatch::query()->where('status', NotificationDispatch::STATUS_QUEUED)->count());
        Mail::assertNothingSent();

        $first = $runner->sendNextQueued();
        $this->assertSame(1, $first['sent']);
        $this->assertSame(1, $first['remaining']);
        Mail::assertSent(NotificationEventMail::class, 1);

        $second = $runner->sendNextQueued();
        $this->assertSame(1, $second['sent']);
        $this->assertSame(0, $second['remaining']);
        Mail::assertSent(NotificationEventMail::class, 2);
    }

}
