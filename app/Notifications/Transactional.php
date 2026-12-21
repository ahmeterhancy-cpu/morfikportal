<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tek sınıflı işlemsel bildirim: e-posta her zaman, WhatsApp yalnız izin + onaylı şablon varsa.
 * Kuyruğa alınır; SMTP/WhatsApp hatası kullanıcıya yansımaz (failed_jobs + notification_logs).
 */
class Transactional extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $template  bildirim anahtarı (log ve WhatsApp şablon eşlemesi)
     * @param  list<string>  $lines  e-posta gövde satırları
     * @param  array{0: string, 1: string}|null  $action  [düğme metni, adres]
     * @param  list<string>|null  $whatsapp  WhatsApp şablon değişkenleri; null = WhatsApp yok
     */
    public function __construct(
        public string $template,
        public string $subject,
        public array $lines,
        public ?array $action = null,
        public ?array $whatsapp = null,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['mail'];
        if ($this->whatsapp !== null && config('morfik.messaging.whatsapp_driver') !== 'none' && isset($notifiable->id) && WhatsAppChannel::enabledFor($notifiable)) {
            $channels[] = WhatsAppChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject);
        if (isset($notifiable->name)) {
            $mail->greeting(__('Merhaba :name,', ['name' => $notifiable->name]));
        }
        foreach ($this->lines as $line) {
            $mail->line($line);
        }
        if ($this->action) {
            $mail->action($this->action[0], $this->action[1]);
        }

        return $mail;
    }

    public function toWhatsApp(object $notifiable): array
    {
        return ['template' => $this->template, 'params' => $this->whatsapp ?? []];
    }
}
