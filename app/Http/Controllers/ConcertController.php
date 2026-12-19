<?php

namespace App\Http\Controllers;

use App\Http\Requests\TourOrderRequest;
use App\Mail\ConcertOrderMail;
use App\Support\ConcertCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConcertController extends Controller
{
    public function index(): View
    {
        return view('concerts.index', [
            'events' => ConcertCatalog::all(),
        ]);
    }

    public function show(string $slug): View
    {
        $event = ConcertCatalog::find($slug);
        abort_if($event === null, 404);

        return view('concerts.show', [
            'event' => $event,
            'related' => collect(ConcertCatalog::all())
                ->reject(fn (array $item): bool => ($item['slug'] ?? '') === $slug)
                ->filter(fn (array $item): bool => ($item['category'] ?? '') === ($event['category'] ?? ''))
                ->take(4)
                ->values()
                ->all(),
        ]);
    }

    public function order(TourOrderRequest $request, string $slug): JsonResponse
    {
        $event = ConcertCatalog::find($slug);
        abort_if($event === null, 404);

        $data = $request->validated();
        $ticket = trim((string) ($data['ticket'] ?? ''));
        $allowedTickets = ConcertCatalog::ticketOptions($event);

        if ($ticket !== '' && ! in_array($ticket, $allowedTickets, true)) {
            throw ValidationException::withMessages([
                'ticket' => 'Выберите билет из списка на странице события.',
            ]);
        }

        Mail::to('order@look4travel.ru')->send(new ConcertOrderMail(
            eventTitle: (string) $event['title'],
            customerName: $data['name'],
            customerPhone: $data['phone'],
            customerEmail: $data['email'],
            guests: (int) $data['guests'],
            ticket: $ticket,
            comment: trim((string) ($data['comment'] ?? '')),
            pageUrl: route('concerts.show', $slug),
        ));

        return response()->json([
            'ok' => true,
            'message' => 'Заявка отправлена. Мы свяжемся с вами.',
        ]);
    }
}
