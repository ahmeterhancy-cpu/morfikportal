<?php

namespace App\Services\Messaging;

use App\Models\Appointment;
use App\Models\Certificate;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\Waitlist;
use App\Notifications\Transactional;
use Illuminate\Support\Facades\Notification;

/** Olay → bildirim eşlemesi. Tüm gönderimler kuyruğa alınır. */
class Notifier
{
    public function orderPaid(Order $order): void
    {
        $order->loadMissing(['user', 'items']);
        $order->user->notify(new Transactional('order_paid', __('Ödemeniz alındı — :n', ['n' => $order->number]), array_merge(
            [__('Siparişinizi aldık, teşekkürler. Sipariş no: :n', ['n' => $order->number])],
            $order->items->map(fn ($i) => '• '.$i->title)->all(),
            [__('Toplam: :t', ['t' => money($order->total)]), __('Eğitimlerinize, biletlerinize ve randevularınıza panelinizden ulaşabilirsiniz.')]
        ), [__('Panelime git'), url('/panel')]));
    }

    public function orderShipped(Order $order): void
    {
        $order->loadMissing('user');
        $order->user->notify(new Transactional('order_shipped', __('Siparişiniz kargoya verildi — :n', ['n' => $order->number]), [
            __(':n numaralı siparişiniz kargoya verildi.', ['n' => $order->number]),
            __('Kargo firması: :c · Takip no: :t', ['c' => $order->carrier, 't' => $order->tracking_number]),
            __('Teslimat adresi: :a', ['a' => $order->shippingAddressText()]),
        ], [__('Siparişlerim'), url('/panel/siparislerim')], [$order->user->name, $order->number, (string) $order->tracking_number]));
    }

    public function bankInstructions(Order $order): void
    {
        $order->loadMissing('user');
        $order->user->notify(new Transactional('bank_transfer_pending', __('Havale bilgileriniz — :n', ['n' => $order->number]), [
            __('Siparişiniz oluşturuldu. Tutar: :t', ['t' => money($order->total)]),
            __('Havale açıklamasına sipariş numaranızı (:n) yazın ve dekontunuzu sipariş sayfasından yükleyin.', ['n' => $order->number]),
            $order->expires_at ? __('Ödeme :d tarihine kadar beklenir.', ['d' => tr_date($order->expires_at)]) : '',
        ], [__('Havale bilgileri ve dekont'), url('/odeme/havale/'.$order->number)]));
    }

    public function appointmentBooked(Appointment $a): void
    {
        $this->appointment($a, 'appointment_booked', __('Randevunuz oluşturuldu'));
    }

    public function appointmentReminder(Appointment $a): void
    {
        $this->appointment($a, 'appointment_reminder', __('Randevu hatırlatma'));
    }

    private function appointment(Appointment $a, string $template, string $subject): void
    {
        $a->loadMissing(['user', 'instructor']);
        $when = tr_date_long($a->starts_at).' '.$a->starts_at->format('H:i');
        $a->user->notify(new Transactional($template, $subject, [
            __('Danışmanlık görüşmeniz: :w (:i)', ['w' => $when, 'i' => $a->instructor->name]),
            __('Görüşme bağlantısı başlamadan kısa süre önce panelinizde görünür.'),
        ], [__('Randevularım'), url('/panel/randevularim')], [$a->user->name, $when]));
    }

    public function eventReminder(Ticket $t): void
    {
        $t->loadMissing(['user', 'session.course', 'session.days']);
        $when = tr_date_long($t->session->starts_at).' '.$t->session->starts_at->format('H:i');
        $online = $t->session->isOnline();
        // Çok günlü oturumda tüm günler: "1. gün · 5 Kas 10:00–17:00; 2. gün · …"
        $days = $t->session->isMultiDay()
            ? [__('Günler: :d', ['d' => $t->session->days->values()->map(fn ($d, $i) => $d->displayLabel($i + 1).' '.$d->starts_at->format('H:i').'–'.$d->ends_at->format('H:i'))->implode('; ')])]
            : [];
        $t->user->notify(new Transactional('event_reminder', __('Etkinlik hatırlatma: :c', ['c' => $t->session->course->title]), [
            $online
                ? __(':c canlı online eğitimi :w tarihinde.', ['c' => $t->session->course->title, 'w' => $when])
                : __(':c etkinliği :w tarihinde. Yer: :v', ['c' => $t->session->course->title, 'w' => $when, 'v' => $t->session->venue ?: $t->session->course->location]),
            ...$days,
            $online
                ? __('Katılım bağlantısı başlamadan kısa süre önce Panelim › Biletlerim\'de görünür.')
                : __('Girişte biletinizin QR kodunu göstermeniz yeterli.'),
        ],[__('Biletlerim'), url('/panel/biletlerim')], [$t->user->name, $t->session->course->title, $when]));
    }

    public function waitlistOffer(Waitlist $w): void
    {
        $w->loadMissing(['user', 'session.course']);
        $until = $w->expires_at?->format('d.m.Y H:i');
        $w->user->notify(new Transactional('waitlist_offer', __('Yer açıldı: :c', ['c' => $w->session->course->title]), [
            __('Beklediğiniz oturumda yer açıldı. Yeriniz :u tarihine kadar sizin için ayrıldı.', ['u' => $until]),
            __('Süre dolarsa yer sıradaki kişiye geçer.'),
        ], [__('Satın al'), url('/etkinlikler/'.$w->session->course->slug)], [$w->user->name, $w->session->course->title, (string) $until]));
    }

    public function subscriptionExpiring(Subscription $s): void
    {
        $s->loadMissing(['user', 'plan']);
        $s->user->notify(new Transactional('subscription_expiring', __('Aboneliğiniz yakında bitiyor'), [
            __(':p aboneliğiniz :d tarihinde sona eriyor.', ['p' => $s->plan->name, 'd' => tr_date($s->ends_at)]),
            __('Kesintisiz erişim için süre bitmeden yenileyebilirsiniz; kalan süreniz korunur.'),
        ], [__('Aboneliği yenile'), url('/uyelik')]));
    }

    public function subscriptionExpired(Subscription $s): void
    {
        $s->loadMissing(['user', 'plan']);
        $s->user->notify(new Transactional('subscription_expired', __('Aboneliğiniz sona erdi'), [
            __(':p aboneliğiniz sona erdi. Satın aldığınız eğitimlere erişiminiz devam eder.', ['p' => $s->plan->name]),
        ], [__('Yeniden abone ol'), url('/uyelik')]));
    }

    public function certificateIssued(Certificate $c): void
    {
        $c->loadMissing(['user', 'course']);
        $c->user->notify(new Transactional('certificate_issued', __('Sertifikanız hazır'), [
            __('Tebrikler! :c eğitimini tamamladınız ve sertifikanız hazır.', ['c' => $c->course->title]),
        ], [__('Sertifikalarım'), url('/panel/sertifikalarim')]));
    }

    public function contactMessage(ContactMessage $m): void
    {
        $to = setting('contact.email');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return; // iletişim e-postası henüz tanımlı değil: mesaj yine de yönetimde görünür
        }
        Notification::route('mail', $to)->notify(new Transactional('contact_message', __('Yeni iletişim mesajı: :n', ['n' => $m->name]), [
            __('Gönderen: :n <:e> :p', ['n' => $m->name, 'e' => $m->email, 'p' => (string) $m->phone]),
            (string) $m->subject, $m->message,
        ], [__('Mesajlar'), url('/yonetim/mesajlar')]));
    }
}
