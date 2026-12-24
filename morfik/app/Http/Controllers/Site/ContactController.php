<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show()
    {
        return view('site.contact');
    }

    public function send(ContactRequest $request)
    {
        // Bal tuzağı: botlar gizli alanı doldurur; sessizce başarılı göster.
        if ($request->filled('website')) {
            return back()->with('status', __('Mesajınız alındı. En kısa sürede dönüş yapacağız.'));
        }

        $message = \App\Models\ContactMessage::create($request->safe()->only(['name', 'email', 'phone', 'subject', 'message']) + ['ip' => $request->ip()]);
        app(\App\Services\Messaging\Notifier::class)->contactMessage($message);

        return back()->with('status', __('Mesajınız alındı. En kısa sürede dönüş yapacağız.'));
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:190']]);

        $subscriber = NewsletterSubscriber::firstOrCreate(['email' => strtolower($data['email'])], ['subscribed_at' => now()]);
        if ($subscriber->unsubscribed_at) { // daha önce ayrılan yeniden kaydolabilir
            $subscriber->update(['unsubscribed_at' => null, 'subscribed_at' => now()]);
        }

        return back()->with('status', __('Bültene kaydınız alındı.'));
    }
}
