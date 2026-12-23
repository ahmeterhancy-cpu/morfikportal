<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Yerel/test sürücüsü (PAYMENT_DRIVER=fake). Gerçek bir ödeme sayfası yerine /odeme/sahte/{sipariş}
 * ekranı açılır; "Başarılı/Başarısız" düğmeleri gerçek sağlayıcı gibi callback rotasına POST eder.
 * İmza: sha256(sipariş_no|referans|tutar|durum|APP_KEY).
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function start(Order $order, Request $request): PaymentStart
    {
        return new PaymentStart(url('/odeme/sahte/'.$order->number));
    }

    public static function sign(string $orderNumber, string $reference, int $amount, string $status): string
    {
        return hash('sha256', implode('|', [$orderNumber, $reference, $amount, $status, config('app.key')]));
    }

    public function handleCallback(Request $request): PaymentResult
    {
        $data = $request->only(['order_number', 'reference', 'amount', 'status', 'hash']);
        $expected = self::sign((string) ($data['order_number'] ?? ''), (string) ($data['reference'] ?? ''), (int) ($data['amount'] ?? 0), (string) ($data['status'] ?? ''));

        if (! hash_equals($expected, (string) ($data['hash'] ?? ''))) {
            return new PaymentResult(verified: false, responseBody: 'INVALID_SIGNATURE');
        }

        return new PaymentResult(
            verified: true,
            orderNumber: $data['order_number'],
            reference: $data['reference'],
            success: ($data['status'] ?? '') === 'success',
            amount: (int) $data['amount'],
            raw: $data,
        );
    }

    public function refund(Payment $payment): bool
    {
        return true;
    }
}
