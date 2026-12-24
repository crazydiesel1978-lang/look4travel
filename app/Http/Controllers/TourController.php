<?php

namespace App\Http\Controllers;

use App\Http\Requests\TourOrderRequest;
use App\Mail\TourOrderMail;
use App\Models\Attraction;
use App\Models\Tour;
use App\Support\TourCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class TourController extends Controller
{
    public function show(Tour $tour): View
    {
        $tour->load([
            'programVariants.days' => fn ($query) => $query->orderBy('sort'),
            'programVariants.days.attractions' => fn ($query) => $query->orderBy('name'),
            'programVariants.days.links.attraction',
            'days' => fn ($query) => $query->orderBy('sort'),
            'days.attractions' => fn ($query) => $query->orderBy('name'),
            'days.links.attraction',
            'prices' => fn ($query) => $query->orderBy('depart_on')->orderBy('sort'),
        ]);

        $programDays = $tour->hasProgramVariants()
            ? $tour->programVariants->flatMap->days
            : $tour->days;

        $cityNames = $programDays->flatMap->cityNames()
            ->merge(TourCopy::routeCities($tour->route))
            ->unique()
            ->values();

        $cities = Attraction::query()
            ->whereIn('name', $cityNames)
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->get()
            ->keyBy('name');

        $sights = $programDays
            ->flatMap->attractions
            ->merge($programDays->flatMap->links->pluck('attraction')->filter())
            ->merge($cities->values())
            ->filter(fn (Attraction $attraction) => filled($attraction->description))
            ->unique('id')
            ->values();

        return view('tour', [
            'tour' => $tour,
            'cities' => $cities,
            'sights' => $sights,
            'programDays' => $programDays,
        ]);
    }

    public function order(TourOrderRequest $request, Tour $tour): JsonResponse
    {
        $data = $request->validated();
        $tourUrl = route('tours.show', $tour, absolute: true);

        Mail::to('order@look4travel.ru')->send(new TourOrderMail(
            tour: $tour,
            customerName: $data['name'],
            customerPhone: $data['phone'],
            customerEmail: $data['email'],
            guests: (int) $data['guests'],
            comment: trim((string) ($data['comment'] ?? '')),
            tourUrl: $tourUrl,
        ));

        return response()->json([
            'ok' => true,
            'message' => 'Заявка отправлена. Мы свяжемся с вами.',
        ]);
    }
}
