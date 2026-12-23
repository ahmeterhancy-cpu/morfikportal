<?php

namespace App\Events;

use App\Models\Certificate;
use Illuminate\Foundation\Events\Dispatchable;

/** Sertifika hazır (e-posta Faz 12'de bu olaya bağlanır). */
class CertificateIssued
{
    use Dispatchable;

    public function __construct(public Certificate $certificate) {}
}
