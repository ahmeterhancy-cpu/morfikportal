<?php

namespace App\Services\Messaging;

use App\Contracts\MessagingChannel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * WhatsApp Business Cloud API (Meta). Yalnız Meta'da ONAYLI şablon mesajları gönderilir.
 * Anahtarlar .env'de: WHATSAPP_PHONE_ID, WHATSAPP_TOKEN. Hata istisna fırlatmaz, false döner (bildirim kuyruğu e-postayla devam eder).
 */
class WhatsAppCloudChannel implements MessagingChannel
{
    public function sendTemplate(string $to, string $template, array $params = []): bool
    {
        $c = config('morfik.messaging.whatsapp');
        if (empty($c['phone_id']) || empty($c['token'])) {
            Log::warning('WhatsApp anahtarları eksik; mesaj gönderilmedi: '.$template);

            return false;
        }

        try {
            Http::withToken($c['token'])->timeout(10)->post("https://graph.facebook.com/v21.0/{$c['phone_id']}/messages", [
                'messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'template',
                'template' => ['name' => $template, 'language' => ['code' => 'tr'], 'components' => [['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], $params)]]],
            ])->throw();

            return true;
        } catch (Throwable $e) {
            Log::warning('WhatsApp gönderilemedi: '.$e->getMessage());

            return false;
        }
    }
}
