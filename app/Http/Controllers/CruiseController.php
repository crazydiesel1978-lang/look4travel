<?php

namespace App\Http\Controllers;

use App\Http\Requests\TourOrderRequest;
use App\Mail\CruiseOrderMail;
use App\Services\Infoflot\CruiseCatalog;
use App\Services\Infoflot\InfoflotException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class CruiseController extends Controller
{
    public function index(Request $request, CruiseCatalog $catalog): View
    {
        try {
            $page = $catalog->page($request->query());
        } catch (InfoflotException $exception) {
            $page = [
                'searching' => false,
                'filters' => [],
                'cities' => [],
                'ships' => [],
                'banners' => [],
                'destinations' => [],
                'collections' => [],
                'buttons' => [],
                'results' => null,
                'error' => $exception->getMessage(),
                'promos' => [],
                'promoTitle' => null,
            ];
        }

        $promos = $catalog->promos();
        $page['promos'] = $promos;
        $promoIds = (string) ($page['filters']['promo'] ?? '');
        $page['promoTitle'] = null;
        foreach ($promos as $promo) {
            if (($promo['ids'] ?? '') === $promoIds) {
                $page['promoTitle'] = $promo['title'] ?? null;
                break;
            }
        }

        return view('cruises.index', $page);
    }

    public function promos(CruiseCatalog $catalog): View
    {
        return view('cruises.promos', [
            'promos' => $catalog->promos(),
        ]);
    }

    public function show(int $cruise, CruiseCatalog $catalog): View
    {
        try {
            $item = $catalog->cruise($cruise);
        } catch (InfoflotException) {
            abort(404);
        }

        return view('cruises.show', ['cruise' => $item]);
    }

    public function order(TourOrderRequest $request, int $cruise, CruiseCatalog $catalog): JsonResponse
    {
        try {
            $item = $catalog->cruise($cruise);
        } catch (InfoflotException) {
            abort(404);
        }

        $data = $request->validated();
        $cruiseUrl = route('cruises.show', $item['id'], absolute: true);
        $infoflotUrl = $item['infoflotUrl'] ?? ('https://www.infoflot.com/cruise/'.$item['id']);

        Mail::to('order@look4travel.ru')->send(new CruiseOrderMail(
            cruise: $item,
            customerName: $data['name'],
            customerPhone: $data['phone'],
            customerEmail: $data['email'],
            guests: (int) $data['guests'],
            comment: trim((string) ($data['comment'] ?? '')),
            cruiseUrl: $cruiseUrl,
            infoflotUrl: $infoflotUrl,
        ));

        return response()->json([
            'ok' => true,
            'message' => 'Заявка отправлена. Мы свяжемся с вами.',
        ]);
    }
}
