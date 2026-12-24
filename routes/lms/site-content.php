<?php

use App\Http\Controllers\Site\BlogController;
use App\Http\Controllers\Site\PageController;
use Illuminate\Support\Facades\Route;

// site-content: modül karşılaştırması (rsanal) ile eklenen rotalar — blog ve serbest sayfalar

Route::middleware('feature:blog')->prefix('blog')->name('blog.')->controller(BlogController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/rss.xml', 'rss')->name('rss');
    Route::get('/kategori/{slug}', 'category')->name('category');
    Route::get('/{slug}', 'show')->name('show');
});

// Yönetim › Sayfalar'dan eklenen serbest sayfalar
Route::get('/sayfa/{slug}', [PageController::class, 'show'])->name('page.show');
