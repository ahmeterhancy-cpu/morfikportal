<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/** Bültenden ayrılma: kişiye özel imzalı bağlantı (yönetimdeki CSV'de her aboneye üretilir). */
class NewsletterUnsubscribeController extends Controller
{
    public static function url(NewsletterSubscriber $subscriber): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['abone' => $subscriber->id, 'e' => sha1(strtolower($subscriber->email))]);
    }

    public function __invoke(Request $request)
    {
        $subscriber = NewsletterSubscriber::find($request->integer('abone'));
        abort_unless($subscriber && hash_equals(sha1(strtolower($subscriber->email)), (string) $request->query('e')), 404);

        if (! $subscriber->unsubscribed_at) {
            $subscriber->update(['unsubscribed_at' => now()]);
        }

        return view('site.newsletter-unsubscribed', ['email' => $subscriber->email]);
    }
}
