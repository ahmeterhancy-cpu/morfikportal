<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kategori sayfası içinde alt başlık (örn. "Fitness Danışmanlık"); boşsa paket başlıksız ilk grupta durur. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consulting_packages', function (Blueprint $table) {
            $table->string('subgroup', 80)->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('consulting_packages', function (Blueprint $table) {
            $table->dropColumn('subgroup');
        });
    }
};
