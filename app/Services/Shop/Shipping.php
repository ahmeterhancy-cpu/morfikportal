<?php

namespace App\Services\Shop;

/**
 * Kargo ücreti: bölge başına sabit ücret, eşik ve üzerindeki alışverişte ücretsiz.
 * Eşik, kupon sonrası ürün tutarına bakar. Ayarlar: shipping.{kktc|tr}.{fee|free_over} (kuruş).
 */
class Shipping
{
    public const REGIONS = ['kktc', 'tr'];

    /** @return array<string, string> */
    public static function regions(): array
    {
        return ['kktc' => __('KKTC'), 'tr' => __('Türkiye')];
    }

    public function fee(string $region, int $goodsTotal): int
    {
        if (! in_array($region, self::REGIONS, true)) {
            throw new \InvalidArgumentException(__('Geçersiz teslimat bölgesi.'));
        }
        $fee = (int) setting("shipping.$region.fee", 0);
        $freeOver = (int) setting("shipping.$region.free_over", 0);

        return $freeOver > 0 && $goodsTotal >= $freeOver ? 0 : $fee;
    }

    /** Ödeme ekranındaki canlı hesap için. @return array<string, array{fee: int, free_over: int}> */
    public function table(): array
    {
        return collect(self::REGIONS)->mapWithKeys(fn ($r) => [$r => [
            'fee' => (int) setting("shipping.$r.fee", 0), 'free_over' => (int) setting("shipping.$r.free_over", 0),
        ]])->all();
    }
}
