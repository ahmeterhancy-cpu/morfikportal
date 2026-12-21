<?php

namespace App\Services\Messaging;

use App\Contracts\MessagingChannel;
use Illuminate\Support\Facades\Log;

/** Yerel/ilk yükleme sürücüsü: hiçbir yere göndermez, günlüğe yazar (WHATSAPP_DRIVER=log). */
class LogMessagingChannel implements MessagingChannel
{
    public function sendTemplate(string $to, string $template, array $params = []): bool
    {
        Log::info('[whatsapp:log] '.$template, ['to' => $to, 'params' => $params]);

        return true;
    }
}
