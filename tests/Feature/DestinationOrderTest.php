<?php

namespace Tests\Feature;

use App\Mail\DestinationOrderMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DestinationOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_vietnam_page_cta_opens_tour_order_form(): void
    {
        $this->get('/vietnam')
            ->assertOk()
            ->assertSee('Подобрать тур во Вьетнам', false)
            ->assertSee('data-tour-order-open', false)
            ->assertSee(route('destinations.order', 'vietnam'), false)
            ->assertSee('tour-order-dialog', false);
    }

    public function test_destination_order_sends_mail(): void
    {
        Mail::fake();

        $this->postJson(route('destinations.order', 'vietnam'), [
            'name' => 'Анна Петрова',
            'phone' => '+7 916 000-00-00',
            'email' => 'anna@example.com',
            'guests' => 2,
            'comment' => 'Фукуок, all inclusive',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
            ]);

        Mail::assertSent(DestinationOrderMail::class, function (DestinationOrderMail $mail): bool {
            return $mail->hasTo('order@look4travel.ru')
                && $mail->destinationTitle === 'Вьетнам'
                && $mail->customerName === 'Анна Петрова'
                && $mail->customerPhone === '+7 916 000-00-00'
                && $mail->customerEmail === 'anna@example.com'
                && $mail->guests === 2
                && $mail->comment === 'Фукуок, all inclusive'
                && str_contains($mail->pageUrl, '/vietnam');
        });
    }

    public function test_destination_order_requires_fields(): void
    {
        $this->postJson(route('destinations.order', 'vietnam'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'email', 'guests']);
    }

    public function test_unknown_destination_returns_not_found(): void
    {
        $this->postJson(route('destinations.order', 'nowhere'), [
            'name' => 'Тест',
            'phone' => '+7 900 000-00-00',
            'email' => 'test@example.com',
            'guests' => 1,
        ])->assertNotFound();
    }
}
