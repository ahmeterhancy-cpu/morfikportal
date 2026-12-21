<?php

use App\Models\TextOverride;
use App\Services\Texts\TextIndex;

it('düzenlenen metin __() ile döner, silinince varsayılana düşer', function () {
    expect(__('Çok yakında yayında.'))->toBe('Çok yakında yayında.');

    $text = TextOverride::create(['key' => 'Çok yakında yayında.', 'value' => 'Yakında burada.']);
    expect(__('Çok yakında yayında.'))->toBe('Yakında burada.');

    $text->delete();
    expect(__('Çok yakında yayında.'))->toBe('Çok yakında yayında.');
});

it('metin dizini koddaki __() çağrılarıyla güncel', function () {
    $this->artisan('morfik:texts-scan', ['--check' => true])->assertSuccessful();
});

it('dizin düz metinleri bulur, grup anahtarlarını atlar', function () {
    $keys = TextIndex::extract("__('Merhaba dünya') trans(\"Çıkış\") __('validation.required') @lang('Kaydet')");

    expect($keys)->toBe(['Merhaba dünya', 'Çıkış', 'Kaydet']);
});
