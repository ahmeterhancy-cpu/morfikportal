<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CalendarEventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CalendarEventRequest;
use App\Models\CalendarEvent;
use App\Services\Calendar\CalendarFeed;
use Illuminate\Http\Request;

/** Yönetim › Takvim: ay görünümü (mobilde liste) + elle kayıt ekle/düzenle/sil. */
class CalendarController extends Controller
{
    public function index(Request $request, CalendarFeed $feed)
    {
        $this->authorize('viewAny', CalendarEvent::class);
        $month = CalendarFeed::month($request->query('ay'));
        [$from, $to] = CalendarFeed::grid($month);
        $editing = $request->filled('duzenle') ? CalendarEvent::find($request->integer('duzenle')) : null;
        if ($editing && $request->user()->cannot('update', $editing)) {
            $editing = null;
        }

        return view('admin.calendar.index', [
            'month' => $month,
            'items' => $feed->admin($request->user(), $from, $to)->groupBy('date'),
            'editing' => $editing,
            'types' => CalendarEventType::options(),
        ]);
    }

    public function store(CalendarEventRequest $request)
    {
        $event = CalendarEvent::create($request->eventData() + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.calendar', ['ay' => $event->starts_at->format('Y-m')])->with('status', __('Takvim kaydı eklendi.'));
    }

    public function update(CalendarEventRequest $request, CalendarEvent $calendarEvent)
    {
        $calendarEvent->update($request->eventData());

        return redirect()->route('admin.calendar', ['ay' => $calendarEvent->starts_at->format('Y-m')])->with('status', __('Kaydedildi.'));
    }

    public function destroy(CalendarEvent $calendarEvent)
    {
        $this->authorize('delete', $calendarEvent);
        $month = $calendarEvent->starts_at->format('Y-m');
        $calendarEvent->delete();

        return redirect()->route('admin.calendar', ['ay' => $month])->with('status', __('Takvim kaydı silindi.'));
    }
}
