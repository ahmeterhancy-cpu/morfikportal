<?php

namespace App\Contracts;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payment\PaymentResult;
use App\Services\Payment\PaymentStart;
use Illuminate\Http\Request;

interface PaymentGateway
{
    /** payments.provider değeri: tiko | fake */
    public function name(): string;

    /** Kart ödemesini başlatır: kullanıcı yönlendirilecek adres. */
    public function start(Order $order, Request $request): PaymentStart;

    /** Sağlayıcı bildirimini (callback) doğrular ve çözer. İmza hatalıysa verified=false. */
    public function handleCallback(Request $request): PaymentResult;

    public function refund(Payment $payment): bool;
}
