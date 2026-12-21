<?php

namespace App\Services\Events;

use App\Enums\WaitlistStatus;
use App\Events\WaitlistOffered;
use App\Models\CourseSession;
use App\Models\User;
use App\Models\Waitlist;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Bekleme listesi: yer açılınca sıradakine 24 saat süreli teklif. Teklif süresince o yer başkasına satılmaz.
 */
class WaitlistService
{
    public const OFFER_HOURS = 24;

    /** Süresi dolmamış teklif sayısı (isteğe bağlı olarak bir kullanıcının kendi teklifi hariç). */
    public function activeOffers(CourseSession $session, ?User $except = null): int
    {
        return $session->waitlists()->where('status', WaitlistStatus::Offered->value)->where('expires_at', '>', now())
            ->when($except, fn ($q) => $q->where('user_id', '!=', $except->id))->count();
    }

    /** Kullanıcının satın alabileceği yer sayısı (null = sınırsız): kalan yer − başkalarına yapılmış teklifler. */
    public function sellableFor(CourseSession $session, ?User $user): ?int
    {
        $remaining = $session->remainingCapacity();

        return $remaining === null ? null : max(0, $remaining - $this->activeOffers($session, $user));
    }

    public function join(User $user, CourseSession $session): Waitlist
    {
        if (! feature('event_capacity') || ! $session->waitlist_enabled) {
            throw new InvalidArgumentException(__('Bu oturum için bekleme listesi yok.'));
        }
        if ($session->remainingCapacity() !== 0) {
            throw new InvalidArgumentException(__('Bu oturumda yer var, doğrudan satın alabilirsiniz.'));
        }
        if ($session->tickets()->where('user_id', $user->id)->where('status', '!=', 'cancelled')->exists()) {
            throw new InvalidArgumentException(__('Bu oturum için zaten biletiniz var.'));
        }

        return Waitlist::updateOrCreate(['course_session_id' => $session->id, 'user_id' => $user->id], ['status' => WaitlistStatus::Waiting, 'offered_at' => null, 'expires_at' => null]);
    }

    public function leave(User $user, CourseSession $session): void
    {
        Waitlist::where('course_session_id', $session->id)->where('user_id', $user->id)->whereIn('status', ['waiting', 'offered'])->delete();
    }

    /** Boş yer kadar sıradakine teklif verir. @return list<Waitlist> */
    public function offerNext(CourseSession $session): array
    {
        if (! feature('event_capacity') || ! $session->waitlist_enabled || $session->capacity === null) {
            return [];
        }

        return DB::transaction(function () use ($session) {
            CourseSession::whereKey($session->id)->lockForUpdate()->first();
            $free = ($session->remainingCapacity() ?? 0) - $this->activeOffers($session);
            $offered = [];

            if ($free > 0) {
                $next = $session->waitlists()->where('status', WaitlistStatus::Waiting->value)->orderBy('created_at')->orderBy('id')->limit($free)->get();
                foreach ($next as $entry) {
                    $entry->update(['status' => WaitlistStatus::Offered, 'offered_at' => now(), 'expires_at' => now()->addHours(self::OFFER_HOURS)]);
                    event(new WaitlistOffered($entry));
                    $offered[] = $entry;
                }
            }

            return $offered;
        });
    }

    /** Süresi dolan teklifleri kapatır ve yeri sıradakine verir (zamanlanmış görev, Faz 12). */
    public function expireOffers(): int
    {
        $expired = Waitlist::where('status', WaitlistStatus::Offered->value)->where('expires_at', '<=', now())->get();
        foreach ($expired as $entry) {
            $entry->update(['status' => WaitlistStatus::Expired]);
        }
        $expired->pluck('course_session_id')->unique()->each(fn ($id) => ($s = CourseSession::find($id)) ? $this->offerNext($s) : null);

        return $expired->count();
    }

    /** Teklif alan kullanıcı bileti satın alınca kayıt "satın aldı" olur. */
    public function markConverted(User|int $user, CourseSession $session): void
    {
        Waitlist::where('course_session_id', $session->id)->where('user_id', $user instanceof User ? $user->id : $user)
            ->whereIn('status', ['waiting', 'offered'])->update(['status' => WaitlistStatus::Converted->value]);
    }
}
