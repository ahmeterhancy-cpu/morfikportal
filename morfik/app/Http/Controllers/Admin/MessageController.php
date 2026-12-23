<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $this->allowed($request);

        return view('admin.messages', [
            'messages' => ContactMessage::when($request->query('durum'), fn ($q, $s) => $q->where('status', $s))->latest()->paginate(25)->withQueryString(),
            'durum' => $request->query('durum'), 'subscribers' => NewsletterSubscriber::whereNull('unsubscribed_at')->count(),
        ]);
    }

    public function update(Request $request, ContactMessage $message)
    {
        $this->allowed($request);
        $message->update($request->validate(['status' => ['required', 'in:new,read,replied']]));

        return back()->with('status', __('Kaydedildi.'));
    }

    public function exportSubscribers(Request $request)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $rows = NewsletterSubscriber::whereNull('unsubscribed_at')->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $w = new CsvWriter;
            $w->openToFile('php://output');
            $w->addRow(Row::fromValues(['E-posta', 'Kayıt tarihi']));
            foreach ($rows as $r) {
                $w->addRow(Row::fromValues([$r->email, $r->subscribed_at?->format('d.m.Y')]));
            }
            $w->close();
        }, 'bulten-aboneleri.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function allowed(Request $request): void
    {
        abort_unless($request->user()->hasAnyRole(['yonetici', 'asistan']), 403);
    }
}
