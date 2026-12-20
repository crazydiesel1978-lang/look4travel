<?php

namespace Tests\Feature;

use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PassportCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->travelTo('2026-03-01 10:00:00');
    }

    public function test_hub_shows_passport_check_banner(): void
    {
        $this->get('/poleznye-ssylki')
            ->assertOk()
            ->assertSee('Проверка паспорта')
            ->assertSee('/poleznye-ssylki/proverka-pasporta', false);
    }

    public function test_passport_check_page_shows_form_faq_and_guide_links(): void
    {
        $this->get('/poleznye-ssylki/proverka-pasporta')
            ->assertOk()
            ->assertSee('Проверка срока')
            ->assertSee('Рассчитать')
            ->assertSee('Дата окончания паспорта')
            ->assertSee('Частые вопросы про срок паспорта')
            ->assertSee('Какой запас срока паспорта обычно нужен?')
            ->assertSee('/poleznye-ssylki/proverka-pasporta/thailand', false)
            ->assertSee('FAQPage', false)
            ->assertSee('WebApplication', false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/proverka-pasporta'), false);
    }

    public function test_country_landing_preselects_thailand_and_keeps_unique_heading(): void
    {
        $this->get('/poleznye-ssylki/proverka-pasporta/thailand')
            ->assertOk()
            ->assertSee('для поездки в Таиланд')
            ->assertSee('value="thailand"', false)
            ->assertSee('/poleznye-ssylki/thailand', false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/proverka-pasporta/thailand'), false);
    }

    public function test_thailand_passport_on_six_month_boundary_is_accepted(): void
    {
        $this->get('/poleznye-ssylki/proverka-pasporta?country=thailand&trip_start=2026-06-01&nights=14&passport_expires_on=2026-12-01')
            ->assertOk()
            ->assertSee('Срок паспорта подходит')
            ->assertSee('01.12.2026')
            ->assertSee('не менее 6 месяцев с даты въезда')
            ->assertSee('/poleznye-ssylki/thailand', false)
            ->assertSee('name="robots"', false);
    }

    public function test_thailand_passport_one_day_before_six_month_boundary_is_rejected(): void
    {
        $this->get('/poleznye-ssylki/proverka-pasporta?country=thailand&trip_start=2026-06-01&nights=14&passport_expires_on=2026-11-30')
            ->assertOk()
            ->assertSee('Срока паспорта не хватает')
            ->assertSee('01.12.2026');
    }

    public function test_turkey_uses_one_hundred_twenty_day_rule_instead_of_six_months(): void
    {
        $this->get('/poleznye-ssylki/proverka-pasporta/turkey?trip_start=2026-06-01&nights=7&passport_expires_on=2026-10-15')
            ->assertOk()
            ->assertSee('около 4 месяцев (120 дней)')
            ->assertSee('29.09.2026')
            ->assertSee('01.12.2026')
            ->assertSee('По правилу страны хватает, но запас лучше увеличить');
    }

    public function test_unknown_country_returns_not_found(): void
    {
        $this->get('/poleznye-ssylki/proverka-pasporta/mars')->assertNotFound();
    }

    public function test_invalid_trip_dates_show_russian_validation_errors(): void
    {
        $this->get('/poleznye-ssylki/proverka-pasporta?country=thailand&trip_start=2026-02-01&nights=0')
            ->assertOk()
            ->assertSee('Дата начала поездки не может быть в прошлом.')
            ->assertSee('Число ночей должно быть от 1 до 365.');
    }

    public function test_country_guide_links_to_passport_check(): void
    {
        $this->get('/poleznye-ssylki/thailand')
            ->assertOk()
            ->assertSee('Проверить срок паспорта')
            ->assertSee('/poleznye-ssylki/proverka-pasporta/thailand', false);
    }

    public function test_travel_memo_links_to_passport_check(): void
    {
        $this->get('/poleznye-ssylki/pamyatka')
            ->assertOk()
            ->assertSee('Проверить срок загранпаспорта')
            ->assertSee('/poleznye-ssylki/proverka-pasporta', false);
    }

    public function test_sitemap_and_llms_include_passport_check_urls(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/poleznye-ssylki/proverka-pasporta', false)
            ->assertSee('/poleznye-ssylki/proverka-pasporta/thailand', false)
            ->assertSee('/poleznye-ssylki/proverka-pasporta/turkey', false);

        $this->get('/poleznye-ssylki/llms.txt')
            ->assertOk()
            ->assertSee(Seo::canonical('/poleznye-ssylki/proverka-pasporta'), false)
            ->assertSee(Seo::canonical('/poleznye-ssylki/proverka-pasporta/thailand'), false);

        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee(Seo::canonical('/poleznye-ssylki/proverka-pasporta'), false);
    }
}
