<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Canlı online etkinlik: oturum mekân yerine toplantı bağlantısıyla (Zoom vb.) yapılır. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('is_live_online')->default(false)->after('location');
        });
        Schema::table('course_sessions', function (Blueprint $table) {
            $table->string('meeting_url')->nullable()->after('venue');
        });
    }

    public function down(): void
    {
        Schema::table('course_sessions', fn (Blueprint $table) => $table->dropColumn('meeting_url'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('is_live_online'));
    }
};
