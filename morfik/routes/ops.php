<?php

use App\Enums\OpsAction;
use App\Http\Controllers\OpsController;
use Illuminate\Support\Facades\Route;

/*
| SSH olmayan paylaşımlı hostingde artisan işleri için korumalı uç nokta.
| Ayrıntı: docs/02-teknik-mimari.md › Ops uç noktası.
*/
Route::match(['GET', 'POST'], '_ops/{action}', OpsController::class)
    ->whereIn('action', OpsAction::values())
    ->name('ops');
