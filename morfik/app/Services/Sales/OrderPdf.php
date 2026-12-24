<?php

namespace App\Services\Sales;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sipariş özeti PDF'i (dompdf, saf PHP). Yasal fatura DEĞİLDİR; fatura muhasebede ayrıca kesilir
 * (e-Arşiv ilk sürümde yok). Her istekte üretilir, saklanmaz.
 */
class OrderPdf
{
    public function download(Order $order): Response
    {
        $order->loadMissing(['user', 'items', 'invoices', 'payments']);
        $company = static fn (string $key) => ($v = (string) setting('company.'.$key, '')) !== '' && ! str_starts_with($v, '[') ? $v : null;

        return Pdf::loadView('pdf.order-summary', [
            'order' => $order,
            'company' => ['title' => $company('title') ?? (string) setting('site.name', config('app.name')), 'tax_office' => $company('tax_office'), 'tax_number' => $company('tax_number')],
            'invoice' => $order->invoices->sortByDesc('id')->first(),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true)->download('siparis-'.$order->number.'.pdf');
    }
}
