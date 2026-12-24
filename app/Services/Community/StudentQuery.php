<?php

namespace App\Services\Community;

use App\Enums\SubscriptionStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Yönetim › Öğrenciler süzgeçleri (liste ve CSV aynı sorguyu kullanır). */
class StudentQuery
{
    /** @return array<string, string> */
    public function tabs(): array
    {
        return [
            '' => __('Tümü'),
            'aktif' => __('Aktif eğitimi olan'),
            'abone' => __('Abone'),
            'yeni' => __('Son 30 gün'),
            'dogrulanmamis' => __('Doğrulanmamış'),
        ];
    }

    /** @return array{q: string, filtre: string, kurs: int|null} */
    public function filters(Request $request): array
    {
        $tab = (string) $request->query('filtre', '');

        return [
            'q' => trim((string) $request->query('q', '')),
            'filtre' => array_key_exists($tab, $this->tabs()) ? $tab : '',
            'kurs' => $request->integer('kurs') ?: null,
        ];
    }

    public function base(): Builder
    {
        return User::role('ogrenci');
    }

    /** @param array{q: string, filtre: string, kurs: int|null} $f */
    public function build(array $f): Builder
    {
        $query = $this->base();

        if ($f['q'] !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $f['q']).'%';
            $digits = preg_replace('/\D/', '', $f['q']);
            $query->where(function (Builder $w) use ($like, $digits) {
                $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like);
                if (strlen($digits) >= 4) {
                    // "0532 123" ↔ "05321234567": boşluksuz telefon araması
                    $w->orWhereRaw("REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') like ?", ['%'.$digits.'%']);
                }
            });
        }

        $this->applyTab($query, $f['filtre']);

        if ($f['kurs']) {
            $query->whereHas('enrollments', fn ($e) => $e->where('course_id', $f['kurs'])->where('status', 'active'));
        }

        return $query;
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        return collect($this->tabs())->map(fn ($label, $key) => $this->applyTab($this->base(), $key)->count())->all();
    }

    private function applyTab(Builder $query, string $tab): Builder
    {
        return match ($tab) {
            'aktif' => $query->whereHas('enrollments', fn ($e) => $e->where('status', 'active')->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()))),
            'abone' => $query->whereHas('subscriptions', fn ($s) => $s->where('status', SubscriptionStatus::Active->value)->where('ends_at', '>', now())),
            'yeni' => $query->where('created_at', '>=', now()->subDays(30)),
            'dogrulanmamis' => $query->whereNull('email_verified_at'),
            default => $query,
        };
    }
}
