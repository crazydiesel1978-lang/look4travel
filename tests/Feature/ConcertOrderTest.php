<?php

namespace Tests\Feature;

use App\Mail\ConcertOrderMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ConcertOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_event_page_has_selectable_tickets_and_order_cta(): void
    {
        $this->get('/koncerty-i-shou/konczert-bruno-mars-v-bangkoke-24-04-2027')
            ->assertOk()
            ->assertSee('Билеты и цены')
            ->assertSee('name="concert_ticket_choice"', false)
            ->assertSee('Стоячие места — 39 810 ₽', false)
            ->assertSee('Оформить выбранный билет')
            ->assertSee('data-concert-order-btn', false)
            ->assertSee(route('concerts.order', 'konczert-bruno-mars-v-bangkoke-24-04-2027'), false);
    }

    public function test_concert_order_sends_mail_with_selected_ticket(): void
    {
        Mail::fake();

        $ticket = 'Стоячие места — 39 810 ₽';

        $this->postJson(route('concerts.order', 'konczert-bruno-mars-v-bangkoke-24-04-2027'), [
            'name' => 'Ирина Смирнова',
            'phone' => '+7 916 111-22-33',
            'email' => 'irina@example.com',
            'guests' => 2,
            'ticket' => $ticket,
            'comment' => 'Нужны места рядом',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
            ]);

        Mail::assertSent(ConcertOrderMail::class, function (ConcertOrderMail $mail) use ($ticket): bool {
            return $mail->hasTo('order@look4travel.ru')
                && str_contains($mail->eventTitle, 'Bruno Mars')
                && $mail->customerName === 'Ирина Смирнова'
                && $mail->customerPhone === '+7 916 111-22-33'
                && $mail->customerEmail === 'irina@example.com'
                && $mail->guests === 2
                && $mail->ticket === $ticket
                && $mail->comment === 'Нужны места рядом'
                && str_contains($mail->pageUrl, '/koncerty-i-shou/konczert-bruno-mars-v-bangkoke-24-04-2027');
        });
    }

    public function test_concert_order_rejects_unknown_ticket(): void
    {
        Mail::fake();

        $this->postJson(route('concerts.order', 'konczert-bruno-mars-v-bangkoke-24-04-2027'), [
            'name' => 'Ирина Смирнова',
            'phone' => '+7 916 111-22-33',
            'email' => 'irina@example.com',
            'guests' => 2,
            'ticket' => 'Несуществующий сектор — 1 ₽',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ticket']);

        Mail::assertNothingSent();
    }
}
