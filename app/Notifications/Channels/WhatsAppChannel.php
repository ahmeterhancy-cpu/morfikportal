<?php

namespace App\Notifications\Channels;

use App\Contracts\MessagingChannel;
use App\Enums\ConsentType;
use App\Models\Consent;
use Illuminate\Notifications\Notification;

/**
 * Laravel bildirim kanalı: `toWhatsApp()` → ['template' => anahtar, 'params' => [...]].
 * Gönderim koşulları: telefon var, kullanıcı ticari ileti/açık rıza vermiş, şablon adı ayarlarda tanımlı (Meta onayı sonrası).
 */
class WhatsAppChannel
{
    public function __construct(private MessagingChannel $driver) {}

    public static function enabledFor(object $user): bool
    {
        return filled($user->phone ?? null) && Consent::where('user_id', $user->id)->whereIn('type', [ConsentType::Etk->value, ConsentType::AcikRiza->value])->latest('id')->value('granted');
    }

    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0')) {
            $digits = '9'.$digits;
        } elseif (! str_starts_with($digits, '90')) {
            $digits = '90'.$digits;
        }

        return strlen($digits) >= 11 ? $digits : null;
    }

    public function send(object $notifiable, Notification $notification): void
    {
        $message = $notification->toWhatsApp($notifiable);
        $to = self::normalize($notifiable->phone ?? null);
        $template = setting('whatsapp.templates.'.$message['template']);

        if (! $to || blank($template)) {
            return; // numara geçersiz veya şablon henüz Meta'da onaylanıp tanımlanmadı: sessizce atla
        }

        $this->driver->sendTemplate($to, (string) $template, $message['params'] ?? []);
    }
}
