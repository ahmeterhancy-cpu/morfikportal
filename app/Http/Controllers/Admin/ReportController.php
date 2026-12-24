<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Sales\SalesStats;
use App\Services\Sales\SpreadsheetExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Satış raporları (yalnız yönetici). Dönem: hazır (donem) veya baslangic–bitis; varsayılan son 30 gün. */
class ReportController extends Controller
{
    public function index(Request $request, SalesStats $stats)
    {
        $this->adminOnly($request);
        [$from, $to, $key] = $this->period($request);
        [$pFrom, $pTo] = SalesStats::previous($from, $to);
        $lines = $stats->lines($from, $to);

        return view('admin.reports', [
            'from' => $from, 'to' => $to, 'period' => $key, 'periods' => $this->periods(),
            'summary' => $stats->summary($from, $to),
            'previous' => $stats->summary($pFrom, $pTo),
            'series' => $stats->series($from, $to),
            'groups' => $stats->byGroup($lines),
            'top' => $stats->topSellers($lines),
            'methods' => $stats->byMethod($from, $to),
            'coupons' => $stats->coupons($from, $to),
            'funnel' => $stats->funnel($from, $to),
            'completion' => $stats->completion(),
        ]);
    }

    public function export(Request $request, SalesStats $stats, SpreadsheetExporter $exporter)
    {
        $this->adminOnly($request);
        [$from, $to] = $this->period($request);
        $lines = $stats->lines($from, $to);
        $tl = fn (int $k) => round($k / 100, 2);
        $s = $stats->summary($from, $to);

        $sheets = [
            'Özet' => [['Gösterge', 'Değer'], ['Dönem', $from->format('d.m.Y').' – '.$to->format('d.m.Y')], ['Ciro (TL)', $tl($s['revenue'])], ['Ödenen sipariş', $s['count']], ['Ortalama sipariş (TL)', $tl($s['average'])], ['Verilen indirim (TL)', $tl($s['discounts'])], ['Kargo geliri (TL)', $tl($s['shipping'])], ['İade (TL)', $tl($s['refunds'])], ['Yeni öğrenci', $s['students']]],
            'Günlük' => array_merge([['Tarih', 'Sipariş', 'Ciro (TL)']], array_map(fn ($p) => [$p['label'], $p['count'], $tl($p['total'])], $stats->series($from, $to)['points'])),
            'Ürün türü' => array_merge([['Tür', 'Adet', 'Ciro (TL)', 'Oran (%)']], array_map(fn ($g) => [$g['label'], $g['quantity'], $tl($g['amount']), $g['pct']], $stats->byGroup($lines))),
            'En çok satanlar' => array_merge([['Ürün', 'Tür', 'Adet', 'Ciro (TL)']], array_map(fn ($r) => [$r['title'], SalesStats::groups()[$r['type']] ?? $r['type'], $r['quantity'], $tl($r['amount'])], $stats->topSellers($lines, 100))),
            'Ödeme yöntemi' => array_merge([['Yöntem', 'Sipariş', 'Ciro (TL)']], array_map(fn ($m) => [$m['label'], $m['count'], $tl($m['amount'])], $stats->byMethod($from, $to))),
            'Kuponlar' => array_merge([['Kod', 'Kullanım', 'İndirim (TL)', 'Sipariş tutarı (TL)']], array_map(fn ($c) => [$c['code'], $c['uses'], $tl($c['discount']), $tl($c['revenue'])], $stats->coupons($from, $to, 100))),
            'Tamamlama' => array_merge([['Kurs', 'Kayıt', 'Tamamlayan', 'Oran (%)']], array_map(fn ($c) => [$c['title'], $c['total'], $c['done'], $c['rate']], $stats->completion(100))),
        ];

        return $exporter->download('rapor-'.$from->format('Y-m-d').'_'.$to->format('Y-m-d'), $sheets, $request->query('format') === 'csv' ? 'csv' : 'xlsx');
    }

    /** @return array<string, string> */
    private function periods(): array
    {
        return ['7gun' => __('Son 7 gün'), '30gun' => __('Son 30 gün'), 'ay' => __('Bu ay'), 'gecen-ay' => __('Geçen ay'), '3ay' => __('Son 3 ay'), 'yil' => __('Bu yıl')];
    }

    /** @return array{0: Carbon, 1: Carbon, 2: string} */
    private function period(Request $request): array
    {
        $now = now();
        if ($request->filled('baslangic') || $request->filled('bitis')) {
            try {
                $from = Carbon::parse($request->query('baslangic', $now->copy()->subDays(29)->toDateString()))->startOfDay();
                $to = Carbon::parse($request->query('bitis', $now->toDateString()))->endOfDay();
                if ($to->lt($from)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }

                return [$from, $to, 'ozel'];
            } catch (\Throwable) {
                // geçersiz tarih → varsayılan dönem
            }
        }

        $key = array_key_exists((string) $request->query('donem'), $this->periods()) ? (string) $request->query('donem') : '30gun';

        return match ($key) {
            '7gun' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay(), $key],
            'ay' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay(), $key],
            'gecen-ay' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth(), $key],
            '3ay' => [$now->copy()->startOfMonth()->subMonthsNoOverflow(2), $now->copy()->endOfDay(), $key],
            'yil' => [$now->copy()->startOfYear(), $now->copy()->endOfDay(), $key],
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay(), '30gun'],
        };
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
