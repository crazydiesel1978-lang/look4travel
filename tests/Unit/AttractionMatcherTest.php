<?php

namespace Tests\Unit;

use App\Models\Attraction;
use App\Services\Tours\AttractionMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttractionMatcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_matches_catalog_sights_and_cities_from_program_text(): void
    {
        $wall = Attraction::query()->create([
            'name' => 'Великая Китайская стена',
            'slug' => 'velikaya-kitajskaya-stena',
            'type' => 'sight',
            'city' => 'Пекин',
            'country' => 'Китай',
            'description' => 'Стена.',
            'photos' => ['attractions/wall.webp'],
        ]);
        $forbidden = Attraction::query()->create([
            'name' => 'Зимний императорский дворец Гугун «Запретный город»',
            'slug' => 'zapretnyj-gorod',
            'type' => 'sight',
            'city' => 'Пекин',
            'country' => 'Китай',
            'description' => 'Дворец.',
            'photos' => ['attractions/gugun.webp'],
        ]);
        $park = Attraction::query()->create([
            'name' => 'Национальный лесопарк Тяньмэньшань',
            'slug' => 'tianmenshan',
            'type' => 'sight',
            'city' => 'Чжанцзяцзе',
            'country' => 'Китай',
            'description' => 'Парк.',
            'photos' => ['attractions/tianmen.webp'],
        ]);
        $lake = Attraction::query()->create([
            'name' => 'Озеро Баофэн',
            'slug' => 'baofeng',
            'type' => 'sight',
            'city' => 'Чжанцзяцзе',
            'country' => 'Китай',
        ]);
        $city = Attraction::query()->create([
            'name' => 'Чжанцзяцзе',
            'slug' => 'zhangjiajie',
            'type' => 'city',
            'country' => 'Китай',
        ]);
        Attraction::query()->create([
            'name' => 'Случайный отель',
            'slug' => 'hotel',
            'type' => 'hotel',
            'city' => 'Чжанцзяцзе',
            'country' => 'Китай',
        ]);
        Attraction::query()->create([
            'name' => 'Большой Каньон Чжанцзяцзе',
            'slug' => 'canyon',
            'type' => 'sight',
            'city' => 'Чжанцзяцзе',
            'country' => 'Китай',
        ]);
        Attraction::query()->create([
            'name' => 'Храм Неба',
            'slug' => 'hram-neba',
            'type' => 'sight',
            'city' => 'Пекин',
            'country' => 'Китай',
        ]);

        $matcher = app(AttractionMatcher::class);

        $day3 = $matcher->match(
            "Чунцин – Чжанцзяцзе\nЭкскурсия по озеру Баофэн, прогулка на лодке.",
            'Китай',
        );
        $this->assertTrue($day3->contains('id', $city->id));
        $this->assertTrue($day3->contains('id', $lake->id));
        $this->assertFalse($day3->contains(fn (Attraction $a) => $a->name === 'Большой Каньон Чжанцзяцзе'));

        $day4 = $matcher->match(
            "Чжанцзяцзе\nЭкскурсия по Национальному лесопарку Тяньмэньшань с обедом.",
            'Китай',
        );
        $this->assertTrue($day4->contains('id', $park->id));
        $this->assertTrue($day4->contains('id', $city->id));

        $beijing = $matcher->match(
            'Прогулка по Запретному городу и Великой Китайской стене.',
            'Китай',
        );
        $this->assertTrue($beijing->contains('id', $forbidden->id));
        $this->assertTrue($beijing->contains('id', $wall->id));
        $this->assertFalse($beijing->contains(fn (Attraction $a) => $a->name === 'Храм Неба'));

        $this->assertTrue($matcher->match('Ничего интересного', 'Китай')->isEmpty());
    }
}
