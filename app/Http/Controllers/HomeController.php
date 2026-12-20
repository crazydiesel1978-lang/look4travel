<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Tour;
use App\Services\Infoflot\CruiseCatalog;
use App\Support\ConcertCatalog;
use App\Support\TourListSorter;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(CruiseCatalog $cruises): View
    {
        $upcomingTours = Tour::query()
            ->where('show_in_banner', true)
            ->with(['prices', 'days.attractions'])
            ->get()
            ->filter(fn (Tour $tour): bool => $tour->nextDeparture() !== null)
            ->sortBy(fn (Tour $tour) => $tour->nextDeparture()->toDateString())
            ->values();

        $nearestCruises = $cruises->homeNearest();

        return view('home', [
            'upcomingTours' => $upcomingTours,
            'banners' => Banner::query()
                ->where('is_active', true)
                ->whereNull('tour_id')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
            'popularTours' => TourListSorter::apply(
                Tour::query()
                    ->where('is_popular', true)
                    ->with(['prices', 'days.attractions'])
                    ->get(),
                TourListSorter::PRICE_ASC,
            ),
            'chinaCruises' => $nearestCruises['china'] ?? [],
            'nileCruises' => $nearestCruises['nile'] ?? [],
            'visaFreeCruises' => $nearestCruises['visaFree'] ?? [],
            'russianGroupCruises' => $nearestCruises['russianGroup'] ?? [],
            'nearestConcerts' => ConcertCatalog::nearest(4),
            'blogPosts' => BlogPost::query()
                ->published()
                ->orderByDesc('posted_at')
                ->orderByDesc('id')
                ->limit(4)
                ->get(),
        ]);
    }
}
