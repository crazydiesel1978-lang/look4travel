<?php

namespace Tests\Feature;

use App\Filament\Resources\GiftCertificateOrderResource\Pages\ManageGiftCertificateOrders;
use App\Mail\GiftCertificateOrderMail;
use App\Models\GiftCertificateOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class GiftCertificateOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_gift_page_renders_amounts_and_form(): void
    {
        $this->get('/gift')
            ->assertOk()
            ->assertSee('Сертификат на', false)
            ->assertSee('50 000 ₽', false)
            ->assertSee('100 000 ₽', false)
            ->assertSee('150 000 ₽', false)
            ->assertSee('Заказать', false)
            ->assertSee('Оплатить', false)
            ->assertSee('name="buyer_name"', false)
            ->assertSee('/images/gift/certificate.jpg', false);
    }

    public function test_order_mode_creates_new_status_and_sends_mail(): void
    {
        Mail::fake();

        $response = $this->postJson(route('gift.order'), [
            'buyer_name' => 'Анна Петрова',
            'buyer_phone' => '+7 900 111-22-33',
            'buyer_email' => 'anna@example.com',
            'amount' => 100000,
            'recipient_name' => 'Мария',
            'wishes' => 'Мальдивы, май',
            'comment' => 'Позвонить вечером',
            'mode' => 'order',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.mode', 'order')
            ->assertJsonPath('order.status', GiftCertificateOrder::STATUS_NEW)
            ->assertJsonPath('order.pay_url', null);

        $order = GiftCertificateOrder::query()->first();
        $this->assertNotNull($order);
        $this->assertSame(100000, $order->amount);
        $this->assertSame('Анна Петрова', $order->buyer_name);
        $this->assertSame('Мария', $order->recipient_name);
        $this->assertSame(GiftCertificateOrder::STATUS_NEW, $order->status);
        $this->assertStringStartsWith('L4T-GIFT-', $order->code);

        Mail::assertSent(GiftCertificateOrderMail::class, function (GiftCertificateOrderMail $mail) use ($order): bool {
            return $mail->hasTo('order@look4travel.ru')
                && $mail->order->is($order);
        });
    }

    public function test_pay_mode_creates_awaiting_payment_and_pay_page(): void
    {
        Mail::fake();

        $response = $this->postJson(route('gift.order'), [
            'buyer_name' => 'Игорь',
            'buyer_phone' => '+7 900 222-33-44',
            'buyer_email' => 'igor@example.com',
            'amount' => 50000,
            'mode' => 'pay',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.status', GiftCertificateOrder::STATUS_AWAITING_PAYMENT);

        $code = $response->json('order.code');
        $payUrl = $response->json('order.pay_url');

        $this->assertSame(url('/gift/pay/'.$code), $payUrl);

        $this->get($payUrl)
            ->assertOk()
            ->assertSee($code, false)
            ->assertSee('50 000 ₽', false)
            ->assertSee('40702810701500066075', false)
            ->assertSee('Ожидает оплаты', false);

        Mail::assertSent(GiftCertificateOrderMail::class);
    }

    public function test_gift_order_requires_fields(): void
    {
        $this->postJson(route('gift.order'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['buyer_name', 'buyer_phone', 'buyer_email', 'amount', 'mode']);
    }

    public function test_admin_can_list_and_mark_paid(): void
    {
        $order = GiftCertificateOrder::query()->create([
            'code' => 'L4T-GIFT-TEST01',
            'amount' => 150000,
            'buyer_name' => 'Тест',
            'buyer_phone' => '+7 900 000-00-00',
            'buyer_email' => 'test@example.com',
            'mode' => GiftCertificateOrder::MODE_PAY,
            'status' => GiftCertificateOrder::STATUS_AWAITING_PAYMENT,
        ]);

        $this->actingAs(User::query()->first());

        Livewire::test(ManageGiftCertificateOrders::class)
            ->assertCanSeeTableRecords([$order])
            ->callTableAction('markPaid', $order)
            ->assertHasNoTableActionErrors();

        $order->refresh();
        $this->assertSame(GiftCertificateOrder::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
    }
}
