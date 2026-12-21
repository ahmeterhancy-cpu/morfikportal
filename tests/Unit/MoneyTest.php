<?php

use App\Support\Money;

it('kuruşu ekran biçimine çevirir', function () {
    expect(Money::format(3999500))->toBe('₺39.995')
        ->and(Money::format(3999550))->toBe('₺39.995,50')
        ->and(Money::format(0))->toBe('₺0')
        ->and(Money::format(-1500))->toBe('−₺15')
        ->and(Money::format(null, symbol: false))->toBe('0');
});

it('metni kuruşa çevirir', function () {
    expect(Money::parse('₺39.995'))->toBe(3999500)
        ->and(Money::parse('39.995,50'))->toBe(3999550)
        ->and(Money::decimal(6000000))->toBe('60000.00');
});
