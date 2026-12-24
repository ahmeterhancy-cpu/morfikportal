<?php

use App\Http\Controllers\Panel\OrderController;
use App\Http\Controllers\Panel\SubscriptionController;
use Illuminate\Support\Facades\Route;

// panel-sales: modül karşılaştırması (rsanal) ile eklenen rotalar

Route::get('/siparislerim/{number}', [OrderController::class, 'show'])->name('panel.orders.show');
Route::get('/siparislerim/{number}/ozet.pdf', [OrderController::class, 'pdf'])->middleware('throttle:20,1')->name('panel.orders.pdf');
Route::post('/siparislerim/{number}/iptal', [OrderController::class, 'cancel'])->middleware('throttle:10,1')->name('panel.orders.cancel');

Route::middleware('feature:membership_page')->group(function () {
    // İptal edilen (yenilenmeyecek) aboneliği süresi bitmeden yeniden "yenilenecek" yapar
    Route::post('/abonelik/{subscription}/devam', [SubscriptionController::class, 'resume'])->name('panel.subscription.resume');
});
