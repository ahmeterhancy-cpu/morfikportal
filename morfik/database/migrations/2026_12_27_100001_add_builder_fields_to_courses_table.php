<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kurs Oluşturucu (27.12.2026): atölye/kamp biçimi, konaklama bilgisi, yeni oturumlar için varsayılan kontenjan.
 * `type` sütunu zaten metin (online | in_person); yeni değer `hybrid` için şema değişikliği gerekmez. Var olan kayıtlar geçerli kalır.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('format', 20)->nullable()->after('type');          // workshop | camp (yalnız yüz yüze)
            $table->text('accommodation')->nullable()->after('location');     // konaklama bilgisi (atölye/kamp)
            $table->unsignedInteger('default_capacity')->nullable()->after('accommodation');
            // Fiyatlama modeli: ücretsiz = true (fiyat 0). Ücretli ama fiyatı 0 olan taslak "fiyat girilmedi" sayılır.
            $table->boolean('is_free')->default(false)->after('price');
        });
        // Var olan fiyatı 0 kayıtlar ücretsiz sayılır
        \Illuminate\Support\Facades\DB::table('courses')->where('price', 0)->update(['is_free' => true]);
    }

    public function down(): void
    {
        // Eski kod `hybrid` türünü tanımaz: geri alınırken hibrit kurslar online kursa döner (oturumları kalır)
        \Illuminate\Support\Facades\DB::table('courses')->where('type', 'hybrid')->update(['type' => 'online']);

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['format', 'accommodation', 'default_capacity', 'is_free']);
        });
    }
};
