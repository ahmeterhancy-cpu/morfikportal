<?php

namespace App\Services\Booking;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Yönetim randevu listesi ve CSV için ortak süzgeç. Eğitmen yalnız kendi randevularını görür. */
class AppointmentFilter
{
    public const PERIODS = ['yaklasan', 'bugun', 'gecmis', 'tumu'];

    /** @return array{donem: string, durum: ?string, egitmen: ?int, q: string, baslangic: ?string, bitis: ?string} */
    public static function filters(Request $request): array
    {
        $period = (string) $request->query('donem', 'yaklasan');

        return [
            'donem' => in_array($period, self::PERIODS, true) ? $period : 'yaklasan',
            'durum' => AppointmentStatus::tryFrom((string) $request->query('durum'))?->value,
            'egitmen' => $request->integer('egitmen') ?: null,
            'q' => trim((string) $request->query('q')),
            'baslangic' => self::date($request->query('baslangic')),
            'bitis' => self::date($request->query('bitis')),
        ];
    }

    public static function query(User $user, array $f): Builder
    {
        $q = Appointment::with(['user', 'instructor', 'credit.package', 'credit.course', 'creator'])
            ->when(! $user->hasAnyRole(['yonetici', 'asistan']), fn ($q) => $q->where('instructor_id', $user->id))
            ->when($f['egitmen'], fn ($q, $id) => $q->where('instructor_id', $id))
            ->when($f['durum'], fn ($q, $s) => $q->where('status', $s))
            ->when($f['baslangic'], fn ($q, $d) => $q->where('starts_at', '>=', $d.' 00:00:00'))
            ->when($f['bitis'], fn ($q, $d) => $q->where('starts_at', '<=', $d.' 23:59:59'))
            ->when($f['q'] !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%'.$f['q'].'%')
                ->orWhere('email', 'like', '%'.$f['q'].'%')->orWhere('phone', 'like', '%'.$f['q'].'%')));

        return match ($f['donem']) {
            'yaklasan' => $q->where('ends_at', '>=', now())->orderBy('starts_at'),
            'bugun' => $q->whereBetween('starts_at', [now()->startOfDay(), now()->endOfDay()])->orderBy('starts_at'),
            'gecmis' => $q->where('ends_at', '<', now())->orderByDesc('starts_at'),
            default => $q->orderByDesc('starts_at'),
        };
    }

    private static function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
