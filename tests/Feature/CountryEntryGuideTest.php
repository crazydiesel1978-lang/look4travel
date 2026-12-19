<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CountryEntryGuideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_hub_lists_all_country_guides(): void
    {
        $response = $this->get('/poleznye-ssylki');

        $response->assertOk()
            ->assertSee('Въезд в')
            ->assertSee('/poleznye-ssylki/kitaj', false)
            ->assertSee('/poleznye-ssylki/vietnam', false)
            ->assertSee('/poleznye-ssylki/thailand', false)
            ->assertSee('/poleznye-ssylki/maldives', false)
            ->assertSee('/poleznye-ssylki/egypt', false)
            ->assertSee('/poleznye-ssylki/turkey', false)
            ->assertSee('/poleznye-ssylki/uae', false)
            ->assertSee('/poleznye-ssylki/sri-lanka', false)
            ->assertSee('/poleznye-ssylki/tanzania', false)
            ->assertSee('/poleznye-ssylki/indonesia', false)
            ->assertSee('/poleznye-ssylki/seychelles', false)
            ->assertSee('/poleznye-ssylki/mauritius', false)
            ->assertSee('/poleznye-ssylki/qatar', false);
    }

    public function test_country_guide_page_renders_infographic_blocks(): void
    {
        $this->get('/poleznye-ssylki/kitaj')
            ->assertOk()
            ->assertSee('Китай')
            ->assertSee('Порядок въезда для граждан РФ')
            ->assertSee('Срок действия паспорта')
            ->assertSee('Таможня')
            ->assertSee('Погода и климат')
            ->assertSee('Важные ссылки')
            ->assertSee('https://www.mid.ru/ru/useful_information/information/entrance_mode/', false)
            ->assertSee('entry-stat', false)
            ->assertSee('entry-link', false);
    }

    public function test_egypt_guide_explains_sinai_stamp_for_sharm_only(): void
    {
        $this->get('/poleznye-ssylki/egypt')
            ->assertOk()
            ->assertSee('Что такое Sinai stamp')
            ->assertSee('только если вы прилетаете в Шарм-эль-Шейх', false)
            ->assertSee('только при прилёте в Шарм-эль-Шейх', false)
            ->assertSee('Хургаду', false)
            ->assertSee('entry-callout-card', false);
    }

    public function test_tanzania_guide_covers_evisa_and_zanzibar(): void
    {
        $this->get('/poleznye-ssylki/tanzania')
            ->assertOk()
            ->assertSee('Танзания')
            ->assertSee('eVisa')
            ->assertSee('Занзибар')
            ->assertSee('Особенности посещения Занзибара')
            ->assertSee('Стоун-Тауне', false)
            ->assertSee('Azam Marine', false)
            ->assertSee('entry-callout-card', false)
            ->assertSee('visa.immigration.go.tz', false)
            ->assertSee('Ordinary');
    }

    public function test_indonesia_guide_covers_visa_free_and_bali(): void
    {
        $this->get('/poleznye-ssylki/indonesia')
            ->assertOk()
            ->assertSee('Индонезия')
            ->assertSee('Без визы')
            ->assertSee('Особенности посещения Бали')
            ->assertSee('All Indonesia', false)
            ->assertSee('Nyepi', false)
            ->assertSee('8 марта 2027', false)
            ->assertSee('26 марта 2028', false)
            ->assertSee('entry-callout-card', false)
            ->assertSee('evisa.imigrasi.go.id', false)
            ->assertSee('allindonesia.imigrasi.go.id', false);
    }

    public function test_seychelles_guide_covers_travel_authorisation(): void
    {
        $this->get('/poleznye-ssylki/seychelles')
            ->assertOk()
            ->assertSee('Сейшелы')
            ->assertSee('Без визы')
            ->assertSee('Travel Authorisation')
            ->assertSee('seychelles.govtas.com', false)
            ->assertSee('Маэ')
            ->assertSee('Праслен')
            ->assertSee('Ла-Диг')
            ->assertSee('Visitor');
    }

    public function test_mauritius_guide_covers_visa_free_entry(): void
    {
        $this->get('/poleznye-ssylki/mauritius')
            ->assertOk()
            ->assertSee('Маврикий')
            ->assertSee('Без визы')
            ->assertSee('до 60 дней')
            ->assertSee('Grand Baie')
            ->assertSee('Le Morne')
            ->assertSee('passport.govmu.org', false)
            ->assertSee('tourism-mauritius.mu', false);
    }

    public function test_qatar_guide_covers_visa_on_arrival(): void
    {
        $this->get('/poleznye-ssylki/qatar')
            ->assertOk()
            ->assertSee('Катар')
            ->assertSee('VOA')
            ->assertSee('до 90 дней')
            ->assertSee('visa on arrival', false)
            ->assertSee('qatar.mid.ru', false)
            ->assertSee('visitqatar.qa', false)
            ->assertSee('Доха');
    }

    public function test_unknown_country_guide_returns_not_found(): void
    {
        $this->get('/poleznye-ssylki/mars')->assertNotFound();
    }

    public function test_sitemap_includes_country_guides(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/poleznye-ssylki/kitaj', false)
            ->assertSee('/poleznye-ssylki/uae', false)
            ->assertSee('/poleznye-ssylki/sri-lanka', false)
            ->assertSee('/poleznye-ssylki/tanzania', false)
            ->assertSee('/poleznye-ssylki/indonesia', false)
            ->assertSee('/poleznye-ssylki/seychelles', false)
            ->assertSee('/poleznye-ssylki/mauritius', false)
            ->assertSee('/poleznye-ssylki/qatar', false);
    }
}
