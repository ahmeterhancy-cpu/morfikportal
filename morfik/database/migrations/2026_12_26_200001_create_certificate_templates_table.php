<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sertifika şablonları (yerleşim, yön, renk, metin, imzalar, görseller) ve kurs/etkinlik
 * başına şablon seçimi. Sertifikada kullanılan şablon saklanır (yeniden indirmede aynı görünüm).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('layout', 20)->default('classic');
            $table->string('orientation', 20)->default('landscape');
            $table->string('primary_color', 20)->default('brand');
            $table->string('accent_color', 20)->default('ink');
            $table->string('title', 160);
            $table->string('intro_text', 500)->nullable();
            $table->text('body_text')->nullable();
            $table->string('signer1_name', 120)->nullable();
            $table->string('signer1_title', 120)->nullable();
            $table->string('signer1_signature_path')->nullable();
            $table->string('signer2_name', 120)->nullable();
            $table->string('signer2_title', 120)->nullable();
            $table->string('signer2_signature_path')->nullable();
            $table->string('background_path')->nullable();
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_qr')->default(true);
            $table->boolean('is_default')->default(false)->index();
            $table->timestamps();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('certificate_template_id')->nullable()->after('certificate_enabled')->constrained('certificate_templates')->nullOnDelete();
        });

        Schema::table('certificates', function (Blueprint $table) {
            $table->foreignId('certificate_template_id')->nullable()->after('pdf_path')->constrained('certificate_templates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', fn (Blueprint $table) => $table->dropConstrainedForeignId('certificate_template_id'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropConstrainedForeignId('certificate_template_id'));
        Schema::dropIfExists('certificate_templates');
    }
};
