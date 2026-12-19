<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelMemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_hub_shows_travel_memo_banner(): void
    {
        $this->get('/poleznye-ssylki')
            ->assertOk()
            ->assertSee('Памятка туриста')
            ->assertSee('/poleznye-ssylki/pamyatka', false);
    }

    public function test_travel_memo_page_shows_infographic_and_exit_check(): void
    {
        $this->get('/poleznye-ssylki/pamyatka')
            ->assertOk()
            ->assertSee('Памятка туриста')
            ->assertSee('Проверить ограничение на выезд')
            ->assertSee('До покупки тура')
            ->assertSee('Перед вылетом')
            ->assertSee('Когда ехать в аэропорт')
            ->assertSee('Ручная кладь и багаж')
            ->assertSee('В ручную кладь')
            ->assertSee('В сдаваемый багаж')
            ->assertSee('Страховка от невыезда')
            ->assertSee('Зачем она нужна')
            ->assertSee('Почему мы рекомендуем взять')
            ->assertSee('Если рейс задерживают — план Cover')
            ->assertSee('форс-мажор', false)
            ->assertSee('быть на связи с вашим агентом', false)
            ->assertSee('Сразу напишите агенту')
            ->assertDontSee('пороги выплаты', false)
            ->assertDontSee('кто платит: авиакомпания или страховка', false)
            ->assertSee('memo-insurance-card', false)
            ->assertSee('https://fssp.gosuslugi.ru/restrictions', false)
            ->assertSee('https://fssp.gov.ru/iss/ip', false)
            ->assertSee('memo-risk', false)
            ->assertSee('memo-checklist', false)
            ->assertSee('memo-timing-card', false)
            ->assertSee('memo-packing-card', false)
            ->assertSee('memo-delay-step', false);
    }

    public function test_sitemap_includes_travel_memo(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/poleznye-ssylki/pamyatka', false);
    }
}
