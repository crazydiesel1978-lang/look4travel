<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CountryEntryGuideController extends Controller
{
    public function show(string $country): View
    {
        $guides = config('country_entry_guides', []);
        $guide = $guides[$country] ?? null;

        if (! is_array($guide)) {
            throw new NotFoundHttpException;
        }

        return view('pages.country-entry-guide', [
            'guide' => $guide,
            'guides' => $guides,
        ]);
    }
}
