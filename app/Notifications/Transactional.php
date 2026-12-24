<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppChannel;
use App\Services\Notifications\TemplateCatalog;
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
     * @param  array<string, string>  $vars  Yönetim › Bildirim şablonları yer tutucuları ({ad} alıcıdan eklenir)
     */
    public function __construct(
        public string $template,
        public string $subject,
        public array $lines,
        public ?array $action = null,
        public ?array $whatsapp = null,
        public array $vars = [],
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
        [$subject, $lines, $action] = [$this->subject, $this->lines, $this->action];

        // Yönetimde düzenlenmiş açık şablon varsa onun metni kullanılır (adres koddan gelir)
        if ($tpl = TemplateCatalog::override($this->template)) {
            $c = TemplateCatalog::compose($tpl->subject, $tpl->body, $tpl->action_label, $this->vars + ['ad' => (string) ($notifiable->name ?? '')]);
            $subject = $c['subject'] !== '' ? $c['subject'] : $subject;
            $lines = $c['lines'] ?: $lines;
            if ($action && $c['action']) {
                $action = [$c['action'], $action[1]];
            }
        }

        $mail = (new MailMessage)->subject($subject);
        if (isset($notifiable->name)) {
            $mail->greeting(__('Merhaba :name,', ['name' => $notifiable->name]));
        }
        foreach ($lines as $line) {
            $mail->line($line);
        }
        if ($action) {
            $mail->action($action[0], $action[1]);
        }

        return $mail;
    }

    public function toWhatsApp(object $notifiable): array
    {
        return ['template' => $this->template, 'params' => $this->whatsapp ?? []];
    }
}
