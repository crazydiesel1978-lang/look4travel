<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class TravelMemoController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.travel-memo', [
            'memo' => config('travel_memo'),
            'countryGuides' => config('country_entry_guides', []),
        ]);
    }
}
