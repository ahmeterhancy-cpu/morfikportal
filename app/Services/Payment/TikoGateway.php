<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Tiko entegrasyonu. UYARI: Tiko API ayrıntıları (uç nokta, imza, callback alanları) docs/06'da
 * "doğrulanacak" durumda; kullanıcıdan geliştirici dokümanı gelene kadar bu sınıf bilerek çalışmaz
 * ve tahmini bir istek GÖNDERMEZ. PAYMENT_DRIVER=tiko yapılırsa açık hata verir.
 */
class TikoGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'tiko';
    }

    public function start(Order $order, Request $request): PaymentStart
    {
        throw new RuntimeException('Tiko entegrasyonu henüz yapılandırılmadı (docs/06, docs/11 #2). PAYMENT_DRIVER=fake kullanın.');
    }

    public function handleCallback(Request $request): PaymentResult
    {
        // İmza doğrulaması bilinmeden hiçbir bildirim kabul edilmez.
        return new PaymentResult(verified: false, responseBody: 'NOT_CONFIGURED');
    }

    public function refund(Payment $payment): bool
    {
        throw new RuntimeException('Tiko iadesi henüz yapılandırılmadı.');
    }
}
