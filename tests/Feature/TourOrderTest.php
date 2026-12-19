<?php

namespace Tests\Feature;

use App\Mail\TourOrderMail;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TourOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_tour_page_has_order_button_and_form(): void
    {
        $tour = Tour::query()->create([
            'source_url' => 'https://example.com/test-tour-order',
            'title' => 'Тестовый тур для заявки',
            'slug' => 'test-tour-order',
            'country' => 'Китай',
        ]);

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee('Заказать')
            ->assertSee('data-tour-order-open', false)
            ->assertSee('tour-order-dialog', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="guests"', false)
            ->assertSee('name="comment"', false);
    }

    public function test_tour_page_hides_past_departure_dates(): void
    {
        $tour = Tour::query()->create([
            'source_url' => 'https://example.com/test-tour-dates',
            'title' => 'Тур с датами',
            'slug' => 'test-tour-dates',
            'country' => 'Китай',
            'provider' => 'itm',
        ]);

        $tour->prices()->create([
            'sort' => 1,
            'depart_on' => now()->subDays(5)->toDateString(),
            'nights' => 7,
            'price_dbl_usd' => 1000,
        ]);
        $tour->prices()->create([
            'sort' => 2,
            'depart_on' => now()->addDays(10)->toDateString(),
            'nights' => 7,
            'price_dbl_usd' => 1200,
        ]);

        $pastLabel = now()->subDays(5)->format('d.m.Y');
        $futureLabel = now()->addDays(10)->format('d.m.Y');

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee($futureLabel)
            ->assertDontSee($pastLabel);
    }

    public function test_tour_page_marks_new_year_departures(): void
    {
        $tour = Tour::query()->create([
            'source_url' => 'https://example.com/test-tour-ny',
            'title' => 'Новогодний тур',
            'slug' => 'test-tour-ny',
            'country' => 'Китай',
            'provider' => 'itm',
        ]);

        $tour->prices()->create([
            'sort' => 1,
            'depart_on' => '2026-12-29',
            'nights' => 7,
            'price_dbl_usd' => 1500,
        ]);
        $tour->prices()->create([
            'sort' => 2,
            'depart_on' => '2027-01-17',
            'nights' => 7,
            'price_dbl_usd' => 1200,
        ]);

        $this->get(route('tours.show', $tour))
            ->assertOk()
            ->assertSee('tour-date-ny', false)
            ->assertSee('Новогодний заезд', false)
            ->assertSee('29.12.2026')
            ->assertSee('17.01.2027');
    }

    public function test_tour_order_sends_mail_with_tour_link(): void
    {
        Mail::fake();

        $tour = Tour::query()->create([
            'source_url' => 'https://example.com/test-tour-order-mail',
            'title' => 'Тестовый тур для заявки',
            'slug' => 'test-tour-order-mail',
            'country' => 'Китай',
        ]);

        $this->postJson(route('tours.order', $tour), [
            'name' => 'Иван Иванов',
            'phone' => '+7 900 000-00-00',
            'email' => 'ivan@example.com',
            'guests' => 3,
            'comment' => 'Нужен номер с видом',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
            ]);

        Mail::assertSent(TourOrderMail::class, function (TourOrderMail $mail) use ($tour): bool {
            return $mail->hasTo('order@look4travel.ru')
                && $mail->tour->is($tour)
                && $mail->customerName === 'Иван Иванов'
                && $mail->customerPhone === '+7 900 000-00-00'
                && $mail->customerEmail === 'ivan@example.com'
                && $mail->guests === 3
                && $mail->comment === 'Нужен номер с видом'
                && str_contains($mail->tourUrl, '/tours/'.$tour->slug);
        });
    }

    public function test_tour_order_requires_fields(): void
    {
        $tour = Tour::query()->create([
            'source_url' => 'https://example.com/test-tour-order-validation',
            'title' => 'Тестовый тур валидации',
            'slug' => 'test-tour-order-validation',
        ]);

        $this->postJson(route('tours.order', $tour), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'email', 'guests']);
    }
}
