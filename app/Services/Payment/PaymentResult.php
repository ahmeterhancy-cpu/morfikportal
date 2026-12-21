<?php

namespace App\Services\Payment;

/** Sağlayıcı bildiriminin çözümlenmiş hâli. `responseBody` sağlayıcıya dönülecek yanıttır. */
final class PaymentResult
{
    public function __construct(
        public readonly bool $verified,
        public readonly ?string $orderNumber = null,
        public readonly ?string $reference = null,
        public readonly bool $success = false,
        public readonly ?int $amount = null,
        public readonly array $raw = [],
        public readonly string $responseBody = 'OK',
    ) {}
}
