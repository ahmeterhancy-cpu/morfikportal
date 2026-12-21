<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Kuyruğa alınır: SMTP hatası kullanıcıya 500 göstermez, failed_jobs'a düşer. */
class VerificationCodeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private string $code, private int $minutes) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('E-posta doğrulama kodunuz'))
            ->greeting(__('Merhaba :name,', ['name' => $notifiable->name]))
            ->line(__('Doğrulama kodunuz:'))
            ->line('**'.$this->code.'**')
            ->line(__('Kod :n dakika geçerlidir. Bu işlemi siz yapmadıysanız bu e-postayı yok sayabilirsiniz.', ['n' => $this->minutes]));
    }
}
