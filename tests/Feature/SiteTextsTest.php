<?php

use App\Models\TextOverride;
use App\Services\Texts\TextIndex;

it('düzenlenen metin __() ile döner, silinince varsayılana düşer', function () {
    expect(__('Abone ol'))->toBe('Abone ol');

    $text = TextOverride::create(['key' => 'Abone ol', 'value' => 'Takip et']);
    expect(__('Abone ol'))->toBe('Takip et');

    $text->delete();
    expect(__('Abone ol'))->toBe('Abone ol');
});

it('metin dizini koddaki __() çağrılarıyla güncel', function () {
    $this->artisan('morfik:texts-scan', ['--check' => true])->assertSuccessful();
});

it('dizin düz metinleri bulur, grup anahtarlarını atlar', function () {
    $keys = TextIndex::extract("__('Merhaba dünya') trans(\"Çıkış\") __('validation.required') @lang('Kaydet')");

    expect($keys)->toBe(['Merhaba dünya', 'Çıkış', 'Kaydet']);
});
