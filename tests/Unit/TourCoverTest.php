<?php

namespace Tests\Unit;

use App\Models\Attraction;
use App\Models\Tour;
use App\Models\TourDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TourCoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_unique_covers_avoid_duplicate_images_across_tour_cards(): void
    {
        $shared = Attraction::query()->create([
            'name' => 'Стена',
            'slug' => 'stena',
            'type' => 'sight',
            'country' => 'Китай',
            'photos' => ['attractions/shared.webp'],
        ]);
        $extra = Attraction::query()->create([
            'name' => 'Храм',
            'slug' => 'hram',
            'type' => 'sight',
            'country' => 'Китай',
            'photos' => ['attractions/extra.webp'],
        ]);

        $first = Tour::query()->create([
            'source_url' => 'https://example.com/tour-1',
            'title' => 'Тур один',
            'slug' => 'tur-odin',
            'country' => 'Китай',
        ]);
        $second = Tour::query()->create([
            'source_url' => 'https://example.com/tour-2',
            'title' => 'Тур два',
            'slug' => 'tur-dva',
            'country' => 'Китай',
        ]);

        $day1 = TourDay::query()->create([
            'tour_id' => $first->id,
            'sort' => 1,
            'day_label' => '1 день',
            'cities' => 'Пекин',
        ]);
        $day1->attractions()->attach([$shared->id, $extra->id]);

        $day2 = TourDay::query()->create([
            'tour_id' => $second->id,
            'sort' => 1,
            'day_label' => '1 день',
            'cities' => 'Пекин',
        ]);
        $day2->attractions()->attach([$shared->id]);

        $tours = Tour::query()
            ->with(['days.attractions'])
            ->whereIn('id', [$first->id, $second->id])
            ->orderBy('id')
            ->get();

        $covers = Tour::uniqueCovers($tours);

        $this->assertSame('/storage/attractions/shared.webp', $covers[$first->id]);
        $this->assertSame('/images/destinations/maps/china-beijing.jpg', $covers[$second->id]);
        $this->assertNotSame($covers[$first->id], $covers[$second->id]);
        $this->assertCount(2, array_unique(array_filter($covers)));
    }

    public function test_selected_cover_and_uploaded_photos_come_first(): void
    {
        $tour = Tour::query()->create([
            'source_url' => 'https://example.com/tour-cover',
            'title' => 'Тур с обложкой',
            'slug' => 'tur-s-oblozhkoj',
            'country' => 'Китай',
            'cover_photos' => ['tour-covers/custom-a.webp', 'tour-covers/custom-b.webp'],
            'cover_path' => '/storage/tour-covers/custom-b.webp',
        ]);

        $this->assertSame('/storage/tour-covers/custom-b.webp', $tour->coverUrl());
        $this->assertSame([
            '/storage/tour-covers/custom-b.webp',
            '/storage/tour-covers/custom-a.webp',
            '/images/destinations/maps/china-beijing.jpg',
            '/images/destinations/maps/china-shanghai.jpg',
            '/images/destinations/maps/china-hainan.jpg',
            '/images/destinations/maps/china-zhangjiajie.jpg',
            '/images/destinations/china.jpg?v=2',
        ], $tour->coverCandidates());
        $this->assertSame('/storage/tour-covers/custom-b.webp', $tour->heroImages()[0] ?? null);
    }
}
