<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Calendar\CalendarFeed;
use Illuminate\Http\Request;

/** /etkinlikler/takvim: yayımlanmış etkinliklerin yaklaşan oturum günleri (ay görünümü, mobilde liste). */
class EventCalendarController extends Controller
{
    public function index(Request $request, CalendarFeed $feed)
    {
        $month = CalendarFeed::month($request->query('ay'));
        if ($month->lt(now()->startOfMonth())) {
            $month = now()->startOfMonth(); // geçmiş ay gösterilmez
        }
        [$from, $to] = CalendarFeed::grid($month);

        return view('site.events.calendar', [
            'month' => $month,
            'items' => $feed->public($from, $to)->groupBy('date'),
        ]);
    }
}
