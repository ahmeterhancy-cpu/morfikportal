<?php

use Illuminate\Support\Facades\Route;

// site-community: modül karşılaştırması (rsanal) ile eklenen rotalar

// Bültenden ayrılma (imzalı, kişiye özel bağlantı)
Route::get('/bulten/ayril', \App\Http\Controllers\Site\NewsletterUnsubscribeController::class)->middleware(['signed', 'throttle:20,1'])->name('newsletter.unsubscribe');
