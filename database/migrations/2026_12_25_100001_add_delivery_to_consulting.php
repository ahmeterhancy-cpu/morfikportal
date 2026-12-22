<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Danışmanlık: görüşme şekli (online/yüz yüze), şehirler, görüşme planı, görsel; randevuda seçilen şekil ve şehir. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consulting_packages', function (Blueprint $table) {
            $table->string('delivery', 20)->default('online')->after('validity_days');
            $table->json('locations')->nullable()->after('delivery');
            $table->json('session_plan')->nullable()->after('locations');
            $table->string('image_path')->nullable()->after('session_plan');
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('mode', 20)->default('online')->after('status');
            $table->string('location', 60)->nullable()->after('mode');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn(['mode', 'location']));
        Schema::table('consulting_packages', fn (Blueprint $table) => $table->dropColumn(['delivery', 'locations', 'session_plan', 'image_path']));
    }
};
