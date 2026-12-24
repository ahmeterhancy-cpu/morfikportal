<?php

namespace App\Services\Sales;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Sipariş listesi süzgeçleri. Liste, sayaçlar ve dışa aktarma ortak kullanır.
 * Parametreler: durum (OrderStatus), donem (hazır dönem), baslangic/bitis (özel aralık), yontem, tur (kalem türü), q, kupon, kargo.
 */
class OrderFilter
{
    public const KEYS = ['durum', 'donem', 'baslangic', 'bitis', 'yontem', 'tur', 'q', 'kupon', 'kargo'];

    /** @return array<string, string> */
    public static function periods(): array
    {
        return ['' => __('Tüm zamanlar'), 'bugun' => __('Bugün'), '7gun' => __('Son 7 gün'), 'ay' => __('Bu ay'), 'gecen-ay' => __('Geçen ay'), '3ay' => __('Son 3 ay'), 'yil' => __('Bu yıl')];
    }

    /** @return array{0: ?Carbon, 1: ?Carbon} */
    public static function range(?string $period, ?string $from = null, ?string $to = null): array
    {
        if (filled($from) || filled($to)) {
            return [self::date($from)?->startOfDay(), self::date($to)?->endOfDay()];
        }
        $now = now();

        return match ($period) {
            'bugun' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            '7gun' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'ay' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'gecen-ay' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            '3ay' => [$now->copy()->startOfMonth()->subMonthsNoOverflow(2), $now->copy()->endOfDay()],
            'yil' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            default => [null, null],
        };
    }

    /** Durum hariç tüm süzgeçler (durum sekmesi sayaçları bundan hesaplanır). */
    public static function base(array $f): Builder
    {
        $query = Order::query();

        [$from, $to] = self::range($f['donem'] ?? null, $f['baslangic'] ?? null, $f['bitis'] ?? null);
        $query->when($from, fn ($q) => $q->where('created_at', '>=', $from))->when($to, fn ($q) => $q->where('created_at', '<=', $to));

        if ($method = PaymentMethod::tryFrom((string) ($f['yontem'] ?? ''))) {
            $query->where('payment_method', $method->value);
        }
        if (array_key_exists((string) ($f['tur'] ?? ''), SalesGroups::labels())) {
            $query->whereHas('items', fn ($q) => $q->where('purchasable_type', $f['tur']));
        }
        if (($f['kupon'] ?? '') === '1') {
            $query->whereNotNull('coupon_code');
        }
        if (($f['kargo'] ?? '') === 'bekliyor') {
            $query->where('status', OrderStatus::Paid->value)->where('shipping_status', 'pending');
        }

        $term = trim((string) ($f['q'] ?? ''));
        if ($term !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $query->where(fn (Builder $w) => $w->where('number', 'like', $like)
                ->orWhere('coupon_code', 'like', $like)
                ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)));
        }

        return $query;
    }

    public static function apply(array $f): Builder
    {
        $query = self::base($f);
        if ($status = OrderStatus::tryFrom((string) ($f['durum'] ?? ''))) {
            $query->where('status', $status->value);
        }

        return $query;
    }

    /** İstekteki süzgeçler (boşlar atılır). */
    public static function fromRequest(array $input): array
    {
        return array_filter(array_intersect_key(array_map(fn ($v) => is_string($v) ? trim($v) : '', $input), array_flip(self::KEYS)), fn ($v) => $v !== '');
    }

    private static function date(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
