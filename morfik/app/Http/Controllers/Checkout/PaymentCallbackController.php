<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CompleteOrder;
use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Ödeme sağlayıcısı bildirimi (CSRF dışı, imza zorunlu). Kullanıcı oturumu yok; yalnız imzalı veri işlenir.
 * Her zaman sağlayıcının beklediği yanıtı döner; iş mantığı CompleteOrder'dadır (idempotent).
 */
class PaymentCallbackController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, CompleteOrder $complete)
    {
        $result = $gateway->handleCallback($request);

        if (! $result->verified) {
            return response($result->responseBody, 400);
        }

        $order = Order::where('number', $result->orderNumber)->first();
        if (! $order) {
            return response('UNKNOWN_ORDER', 404);
        }

        if ($result->success) {
            $complete->handle($order, $gateway->name(), $result->reference, (int) $result->amount, $result->raw);
        } elseif ($order->status === OrderStatus::Pending) {
            $order->update(['status' => OrderStatus::Failed]);
            $order->payments()->firstOrCreate(
                ['provider' => $gateway->name(), 'provider_reference' => $result->reference],
                ['status' => 'failed', 'amount' => (int) $result->amount, 'raw' => $result->raw]
            );
        }

        return response($result->responseBody, 200);
    }
}
