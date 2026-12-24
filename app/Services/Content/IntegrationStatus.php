<?php

namespace App\Services\Content;

/** Ayarlar › Entegrasyonlar: .env'den salt okunur durum (gizli değer gösterilmez). */
final class IntegrationStatus
{
    /** @return list<array{name: string, detail: string, status: string, tone: string}> */
    public static function all(): array
    {
        $pay = (string) config('morfik.payment.driver');
        $mail = (string) config('mail.default');
        $video = (string) config('morfik.video.driver');
        $meeting = (string) config('morfik.meeting.driver');
        $wa = (string) config('morfik.messaging.whatsapp_driver');
        $queue = (string) config('queue.default');

        return [
            ['name' => __('Kart ödemesi'), 'detail' => 'PAYMENT_DRIVER='.$pay, 'status' => $pay === 'tiko' ? __('Tiko') : __('Sahte sürücü (test)'), 'tone' => $pay === 'tiko' ? 'success' : 'warning'],
            ['name' => __('E-posta gönderimi'), 'detail' => 'MAIL_MAILER='.$mail, 'status' => in_array($mail, ['log', 'array'], true) ? __('Günlüğe yazılıyor (gönderilmiyor)') : __('Açık'), 'tone' => in_array($mail, ['log', 'array'], true) ? 'warning' : 'success'],
            ['name' => __('Kuyruk'), 'detail' => 'QUEUE_CONNECTION='.$queue, 'status' => $queue === 'sync' ? __('Anında (kuyruksuz)') : __('Veritabanı + cron'), 'tone' => $queue === 'sync' ? 'warning' : 'success'],
            ['name' => __('Video'), 'detail' => 'VIDEO_PROVIDER='.$video, 'status' => $video === 'fake' ? __('Sahte sürücü') : ucfirst($video), 'tone' => $video === 'fake' ? 'neutral' : 'success'],
            ['name' => __('Görüşme bağlantıları'), 'detail' => 'MEETING_DRIVER='.$meeting, 'status' => $meeting === 'zoom' ? (filled(config('morfik.meeting.zoom.account_id')) ? __('Zoom bağlı') : __('Zoom anahtarı eksik')) : __('Elle bağlantı'), 'tone' => $meeting === 'zoom' ? 'success' : 'neutral'],
            ['name' => __('WhatsApp'), 'detail' => 'WHATSAPP_DRIVER='.$wa, 'status' => $wa === 'cloud' ? __('Meta Cloud API') : __('Kapalı (günlüğe yazılıyor)'), 'tone' => $wa === 'cloud' ? 'success' : 'neutral'],
        ];
    }
}
