<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Tour;
use App\Support\TourListSorter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(Request $request, Page $page): View|Response
    {
        $view = view()->exists('pages.'.$page->slug)
            ? 'pages.'.$page->slug
            : 'page';

        $data = [
            'page' => $page,
        ];

        if ($page->slug === 'kitaj') {
            $sort = TourListSorter::normalize($request->query('sort'));
            $tours = Tour::query()
                ->where('country', 'Китай')
                ->with(['prices', 'days.attractions'])
                ->orderByDesc('parsed_at')
                ->orderByDesc('id')
                ->get();

            $data['tourSort'] = $sort;
            $data['chinaTours'] = TourListSorter::apply($tours, $sort);
        }

        if ($page->slug === 'cabinet') {
            return response()
                ->view($view, $data)
                ->header('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet, noimageindex');
        }

        return view($view, $data);
    }
}
