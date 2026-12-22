<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Danışmanlık paketlerinde kategori: danismanlik (Danışmanlıklar) | sifa (Şifa ve Enerji Çalışmaları). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consulting_packages', function (Blueprint $table) {
            $table->string('category', 30)->default('danismanlik')->index()->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('consulting_packages', fn (Blueprint $table) => $table->dropColumn('category'));
    }
};
