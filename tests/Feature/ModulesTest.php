<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Route;

it('modül anahtarları ilk sürümde açıktır', function () {
    foreach (['certificates', 'appointments', 'event_capacity', 'membership_page'] as $name) {
        expect(feature($name))->toBeTrue("{$name} açık olmalı");
    }
});

it('kapalı modülün rotası 404 verir, açıkken 200', function () {
    Route::get('/_test-modul', fn () => 'ok')->middleware('feature:certificates');

    $this->get('/_test-modul')->assertOk();

    config(['morfik.features.certificates' => false]);
    $this->get('/_test-modul')->assertNotFound();
});

it('yönetim ayarı config değerini ezer', function () {
    expect(feature('certificates'))->toBeTrue();

    Setting::create(['group' => 'features', 'key' => 'certificates', 'value' => false]);

    expect(feature('certificates'))->toBeFalse();
});
