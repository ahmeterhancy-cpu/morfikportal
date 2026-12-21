<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Yönetim › Site Metinleri: koddaki varsayılan metnin yerine geçen değerler. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('text_overrides', function (Blueprint $table) {
            $table->id();
            $table->char('key_hash', 40)->unique(); // sha1(key): uzun metinler için benzersiz dizin
            $table->text('key');                    // varsayılan (koddaki) metin = çeviri anahtarı
            $table->text('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('text_overrides');
    }
};
