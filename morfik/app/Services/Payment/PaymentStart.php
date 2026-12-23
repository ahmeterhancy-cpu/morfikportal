<?php

namespace App\Services\Payment;

final class PaymentStart
{
    public function __construct(public readonly string $redirectUrl, public readonly ?string $reference = null) {}
}
