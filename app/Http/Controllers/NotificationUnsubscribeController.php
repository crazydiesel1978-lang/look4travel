<?php

namespace App\Http\Controllers;

use App\Models\NotificationDispatch;
use App\Models\NotificationUnsubscribe;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NotificationUnsubscribeController extends Controller
{
    public function __invoke(Request $request): View|Response
    {
        abort_unless($request->hasValidSignature(), 403);

        $email = strtolower(trim((string) $request->query('email', $request->input('email', ''))));
        abort_unless($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL), 422);

        NotificationUnsubscribe::unsubscribe($email, 'email_link');

        NotificationDispatch::query()
            ->where('recipient_email', $email)
            ->whereNull('unsubscribed_at')
            ->update(['unsubscribed_at' => now()]);

        if ($request->isMethod('post')) {
            return response('OK', 200);
        }

        return view('notifications.unsubscribed', [
            'email' => $email,
        ]);
    }
}
