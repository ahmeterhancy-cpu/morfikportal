<?php

use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SubscriberController;
use Illuminate\Support\Facades\Route;

// admin-sales: modül karşılaştırması (rsanal) ile eklenen rotalar

// Siparişler: yönetici notu, fatura bilgisi, sipariş özeti PDF
Route::post('siparisler/{order}/not', [OrderController::class, 'note'])->name('orders.note');
Route::post('siparisler/{order}/fatura', [OrderController::class, 'invoice'])->name('orders.invoice');
Route::get('siparisler/{order}/ozet.pdf', [OrderController::class, 'pdf'])->name('orders.pdf');

// Kuponlar: ayrı oluşturma/düzenleme ekranı, kullanım geçmişi, aç/kapa, kopyala, dışa aktar
Route::prefix('kuponlar')->name('coupons.')->group(function () {
    Route::get('/yeni', [CouponController::class, 'create'])->name('create');
    Route::get('/disa-aktar', [CouponController::class, 'export'])->name('export');
    Route::get('/{coupon}', [CouponController::class, 'show'])->name('show');
    Route::get('/{coupon}/kullanimlar', [CouponController::class, 'redemptions'])->name('redemptions');
    Route::post('/{coupon}/durum', [CouponController::class, 'toggle'])->name('toggle');
    Route::post('/{coupon}/kopyala', [CouponController::class, 'duplicate'])->name('duplicate');
});

// Abonelik: plan formu ayrı ekranda, aboneler listesi, elle abonelik verme, dışa aktarma
Route::middleware('feature:membership_page')->prefix('abonelikler')->name('plans.')->group(function () {
    Route::get('/yeni', [PlanController::class, 'create'])->name('create');
    Route::get('/aboneler', [SubscriberController::class, 'index'])->name('subscribers');
    Route::get('/aboneler/disa-aktar', [SubscriberController::class, 'export'])->name('subscribers.export');
    Route::post('/abone-ver', [SubscriberController::class, 'store'])->name('subscribers.store');
    Route::get('/{plan}/duzenle', [PlanController::class, 'edit'])->name('edit');
});

// Raporlar: XLSX / CSV
Route::get('raporlar/disa-aktar', [ReportController::class, 'export'])->name('reports.export');
