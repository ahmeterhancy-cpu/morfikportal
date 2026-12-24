<?php

namespace App\Services\Events;

use App\Models\CourseSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Oturum günlerini formdan eşitler. Satır kimliği verilen gün güncellenir (yoklaması korunur),
 * kimliksiz satır yeni gün olur, listede olmayan gün silinir; yoklaması alınmış gün silinmez.
 * Oturumun başlangıç/bitişi ilk günün başı ve son günün sonu olur.
 */
class SessionDays
{
    public const MAX_DAYS = 31;

    /** @param list<array{id?: int|null, starts_at: Carbon, ends_at: Carbon, label?: string|null}> $rows */
    public function sync(CourseSession $session, array $rows): void
    {
        if ($rows === []) {
            throw ValidationException::withMessages(['days' => __('En az bir gün girin.')]);
        }
        usort($rows, fn ($a, $b) => $a['starts_at'] <=> $b['starts_at']);

        DB::transaction(function () use ($session, $rows) {
            $existing = $session->days()->withCount('attendances')->get()->keyBy('id');
            $keep = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id);

            $removed = $existing->reject(fn ($day) => $keep->contains($day->id));
            if ($removed->contains(fn ($day) => $day->attendances_count > 0)) {
                throw ValidationException::withMessages(['days' => __('Yoklaması alınmış gün silinemez.')]);
            }
            $removed->each->delete();

            foreach (array_values($rows) as $i => $row) {
                $data = ['starts_at' => $row['starts_at'], 'ends_at' => $row['ends_at'], 'label' => $row['label'] ?? null, 'sort_order' => $i];
                if (! empty($row['id']) && $existing->has((int) $row['id'])) {
                    $existing[(int) $row['id']]->update($data);
                } else {
                    $session->days()->create($data);
                }
            }

            // Doğrudan sorguyla: model olayı tek günü yeniden yazmasın
            CourseSession::whereKey($session->id)->update(['starts_at' => $rows[0]['starts_at'], 'ends_at' => end($rows)['ends_at']]);
        });

        $session->refresh()->load('days');
    }
}
