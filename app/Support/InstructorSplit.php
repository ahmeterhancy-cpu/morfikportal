<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Çok eğitmenli kursta eğitmen payının kişilere bölünmesi.
 * Yüzdeler ya hepsi boş (eşit bölüşüm) ya hepsi dolu ve toplam 100. Kuruş yuvarlaması aşağı; artan sorumluya (listede ilk).
 */
final class InstructorSplit
{
    /** Ağırlık ölçeği (kurs başına 10000 = %100); havuz dağıtımında kesirli eşit bölüşümü tam sayıyla taşır. */
    public const SCALE = 10000;

    /**
     * @param  list<array{0:int,1:?int}>  $members  [kullanıcı id, yüzde|null], ilk = sorumlu
     * @return array<int, int> kullanıcı id => tutar
     */
    public static function split(int $amount, array $members): array
    {
        if ($members === []) {
            return [];
        }
        $byPct = self::byPercent($members);
        $n = count($members);
        $out = [];
        $given = 0;
        foreach (array_slice($members, 1) as [$id, $pct]) {
            $out[$id] = $byPct ? intdiv($amount * (int) $pct, 100) : intdiv($amount, $n);
            $given += $out[$id];
        }

        return [$members[0][0] => $amount - $given] + $out;
    }

    /**
     * Kişi başına ağırlık (toplam SCALE). Eşit bölüşümde artan birim sorumluya.
     *
     * @param  list<array{0:int,1:?int}>  $members
     * @return array<int, int>
     */
    public static function weights(array $members): array
    {
        if ($members === []) {
            return [];
        }
        $byPct = self::byPercent($members);
        $out = [];
        foreach ($members as [$id, $pct]) {
            $out[$id] = $byPct ? (int) $pct * (self::SCALE / 100) : intdiv(self::SCALE, count($members));
        }
        $out[$members[0][0]] += self::SCALE - array_sum($out);

        return $out;
    }

    /** @param  list<array{0:int,1:?int}>  $members */
    public static function byPercent(array $members): bool
    {
        $pcts = array_map(fn ($m) => $m[1], $members);

        return $pcts !== [] && ! in_array(null, $pcts, true) && array_sum($pcts) === 100;
    }

    /**
     * Formdaki kişi başı yüzdeler (instructor_shares[kullanıcı id]): hepsi boş → null (eşit), aksi hâlde hepsi dolu ve toplam 100.
     *
     * @param  list<int>  $userIds
     * @return array<int, int>|null
     */
    public static function fromRequest(Request $request, array $userIds): ?array
    {
        $raw = (array) $request->input('instructor_shares', []);
        $vals = [];
        foreach ($userIds as $id) {
            $v = $raw[$id] ?? null;
            $vals[$id] = ($v === null || $v === '') ? null : $v;
        }
        $filled = array_filter($vals, fn ($v) => $v !== null);
        if ($filled === []) {
            return null;
        }
        foreach ($filled as $v) {
            if (! is_numeric($v) || (int) $v != $v || (int) $v < 0 || (int) $v > 100) {
                throw ValidationException::withMessages(['instructor_shares' => __('Eğitmen payları 0 ile 100 arasında tam sayı olmalı.')]);
            }
        }
        $vals = array_map(fn ($v) => $v === null ? null : (int) $v, $vals);
        if (count($filled) !== count($vals) || array_sum($vals) !== 100) {
            throw ValidationException::withMessages(['instructor_shares' => __('Eğitmen paylarının hepsini doldurun ve toplamı 100 olsun (ya da hepsini boş bırakıp eşit bölün).')]);
        }

        return $vals;
    }
}
