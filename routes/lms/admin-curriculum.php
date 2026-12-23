<?php

// admin-curriculum: LMS genişletmesi (24.12.2026). Üst dosyanın grubu içinde yüklenir.

use App\Http\Controllers\Admin\CurriculumController;
use Illuminate\Support\Facades\Route;

Route::prefix('kurslar/{course}')->name('curriculum.')->group(function () {
    // Sürükle-bırak: tam sıra (JSON)
    Route::post('/mufredat/siralama', [CurriculumController::class, 'reorder'])->name('reorder');
    // Satır içi hızlı düzenleme (JSON)
    Route::patch('/dersler/{lesson}/hizli', [CurriculumController::class, 'quickLesson'])->name('lesson.quick');
});
