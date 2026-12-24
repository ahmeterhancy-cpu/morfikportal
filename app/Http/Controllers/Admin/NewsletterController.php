<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\NewsletterUnsubscribeController;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;

/** Bülten aboneleri (yalnız yönetici): liste, süzgeç, listeden çıkar/geri ekle, sil, CSV. Gönderim dış serviste yapılır. */
class NewsletterController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.newsletter', [
            'subscribers' => $this->query($request)->latest('id')->paginate(50)->withQueryString(),
            'durum' => $this->status($request),
            'q' => trim((string) $request->query('q', '')),
            'counts' => [
                'aktif' => NewsletterSubscriber::whereNull('unsubscribed_at')->count(),
                'ayrilan' => NewsletterSubscriber::whereNotNull('unsubscribed_at')->count(),
                'tumu' => NewsletterSubscriber::count(),
            ],
        ]);
    }

    public function export(Request $request)
    {
        $this->adminOnly($request);
        $rows = $this->query($request)->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $w = new CsvWriter;
            $w->openToFile('php://output');
            $w->addRow(Row::fromValues(['E-posta', 'Kayıt tarihi', 'Ayrılma tarihi', 'Ayrılma bağlantısı']));
            foreach ($rows as $r) {
                $w->addRow(Row::fromValues([$r->email, ($r->subscribed_at ?? $r->created_at)?->format('d.m.Y H:i'), $r->unsubscribed_at?->format('d.m.Y H:i') ?? '', $r->unsubscribed_at ? '' : NewsletterUnsubscribeController::url($r)]));
            }
            $w->close();
        }, 'bulten-aboneleri-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function update(Request $request, NewsletterSubscriber $subscriber)
    {
        $this->adminOnly($request);
        $off = $request->validate(['unsubscribed' => ['required', 'boolean']])['unsubscribed'];
        $subscriber->update(['unsubscribed_at' => $off ? now() : null, 'subscribed_at' => $off ? $subscriber->subscribed_at : now()]);

        return back()->with('status', $off ? __(':e listeden çıkarıldı.', ['e' => $subscriber->email]) : __(':e yeniden eklendi.', ['e' => $subscriber->email]));
    }

    public function destroy(Request $request, NewsletterSubscriber $subscriber)
    {
        $this->adminOnly($request);
        $subscriber->delete();

        return back()->with('status', __(':e silindi.', ['e' => $subscriber->email]));
    }

    private function query(Request $request): Builder
    {
        $q = trim((string) $request->query('q', ''));

        return NewsletterSubscriber::query()
            ->when($this->status($request) === 'aktif', fn ($w) => $w->whereNull('unsubscribed_at'))
            ->when($this->status($request) === 'ayrilan', fn ($w) => $w->whereNotNull('unsubscribed_at'))
            ->when($q !== '', fn ($w) => $w->where('email', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%'));
    }

    private function status(Request $request): string
    {
        $s = (string) $request->query('durum', 'aktif');

        return in_array($s, ['aktif', 'ayrilan', 'tumu'], true) ? $s : 'aktif';
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
