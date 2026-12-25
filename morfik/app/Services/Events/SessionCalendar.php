<?php

namespace App\Services\Events;

use App\Models\CourseSession;
use Illuminate\Support\Collection;

/**
 * Eğitim sayfasındaki ay takvimi için oturum günleri. Çok günlü oturum her gününde görünür;
 * gün kaydı olmayan (eski) oturum başlangıç gününde sayılır. Saatler uygulama saat dilimindedir.
 */
class SessionCalendar
{
    /** 3 ve üzeri oturumda varsayılan görünüm takvim, altında liste. */
    public const CALENDAR_FROM = 3;

    /**
     * @param  Collection<int, CourseSession>  $sessions  `days` ilişkisi yüklü
     * @return array{dates: list<string>, sessions: array<int, list<string>>, labels: array<string, string>, view: string}
     */
    public function build(Collection $sessions): array
    {
        $bySession = [];
        foreach ($sessions as $s) {
            $days = $s->relationLoaded('days') ? $s->days : $s->days()->get();
            $dates = $days->isNotEmpty()
                ? $days->map(fn ($d) => $d->starts_at->format('Y-m-d'))
                : collect([$s->starts_at->format('Y-m-d')]);
            $bySession[$s->id] = $dates->unique()->sort()->values()->all();
        }
        $all = collect($bySession)->flatten()->unique()->sort()->values()->all();

        return [
            'dates' => $all,
            'sessions' => $bySession,
            'labels' => collect($all)->mapWithKeys(fn ($d) => [$d => tr_date_long($d).' · '.\Illuminate\Support\Carbon::parse($d)->locale('tr')->translatedFormat('l')])->all(),
            'view' => $sessions->count() >= self::CALENDAR_FROM ? 'calendar' : 'list',
        ];
    }

    /** Takvim bileşeni için Türkçe ay adları. @return list<string> */
    public static function monthNames(): array
    {
        return [__('Ocak'), __('Şubat'), __('Mart'), __('Nisan'), __('Mayıs'), __('Haziran'), __('Temmuz'), __('Ağustos'), __('Eylül'), __('Ekim'), __('Kasım'), __('Aralık')];
    }
}
