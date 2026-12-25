<?php

namespace App\Actions\Orders;

use App\Actions\Events\CancelTicket;
use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Models\ConsultingCredit;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ödenmiş siparişi iade durumuna alır ve teslimatı geri çeker: erişim iptal, bilet iptal (yer bekleyene teklif),
 * kullanılmamış danışmanlık hakları sıfırlanır, abonelik sonlandırılır. Kart iadesi sağlayıcıdan denenir;
 * başarısızsa `manual_refund_needed` döner (para iadesi sağlayıcı panelinden elle yapılır).
 */
class RefundOrder
{
    public function __construct(private CancelTicket $cancelTicket) {}

    /** @return 'refunded'|'manual_refund_needed'|'not_refundable' */
    public function handle(Order $order, ?User $by = null, ?string $reason = null, ?string $reference = null): string
    {
        if ($order->status !== OrderStatus::Paid) {
            return 'not_refundable';
        }

        $manual = false;
        if ($order->payment_method?->value === 'card') {
            $payment = $order->payments()->where('status', 'succeeded')->latest('id')->first();
            try {
                $manual = ! ($payment && app(PaymentGateway::class)->refund($payment));
            } catch (Throwable) {
                $manual = true;
            }
        }

        $itemIds = $order->items()->pluck('id');

        DB::transaction(function () use ($order, $itemIds, $by, $reason, $reference) {
            $order->update(['status' => OrderStatus::Refunded, 'refunded_at' => now(), 'refunded_by' => $by?->id, 'refund_reason' => $reason, 'refund_reference' => $reference]);
            OrderEvent::record($order, 'refunded', $by, $reason);
            Enrollment::whereIn('order_item_id', $itemIds)->update(['status' => 'revoked']);
            // Paket hakları ve eğitimle gelen birebir görüşme hakları (kurs/oturum kalemine bağlı) birlikte sıfırlanır
            ConsultingCredit::whereIn('order_item_id', $itemIds)->update(['remaining' => 0]);
            Subscription::where('order_id', $order->id)->update(['status' => 'cancelled', 'cancelled_at' => now(), 'ends_at' => now()]);
            app(\App\Services\Earnings\EarningsService::class)->reverse($order);
        });

        Ticket::whereIn('order_item_id', $itemIds)->get()->each(fn ($t) => $this->cancelTicket->handle($t));

        return $manual ? 'manual_refund_needed' : 'refunded';
    }
}
