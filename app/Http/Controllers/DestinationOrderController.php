<?php

namespace App\Http\Controllers;

use App\Http\Requests\TourOrderRequest;
use App\Mail\DestinationOrderMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class DestinationOrderController extends Controller
{
    public function __invoke(TourOrderRequest $request, string $destination): JsonResponse
    {
        $config = config('destinations.'.$destination);

        if (! is_array($config) || empty($config['title'])) {
            abort(404);
        }

        $data = $request->validated();
        $pageUrl = url('/'.$destination);

        Mail::to('order@look4travel.ru')->send(new DestinationOrderMail(
            destinationTitle: (string) $config['title'],
            customerName: $data['name'],
            customerPhone: $data['phone'],
            customerEmail: $data['email'],
            guests: (int) $data['guests'],
            comment: trim((string) ($data['comment'] ?? '')),
            pageUrl: $pageUrl,
        ));

        return response()->json([
            'ok' => true,
            'message' => 'Заявка отправлена. Мы свяжемся с вами.',
        ]);
    }
}
