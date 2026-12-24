<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Müfredat genişletmesi: kademeli açılış (drip), canlı ders alanları, son görüntülenme. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->unsignedSmallInteger('drip_days')->nullable()->after('is_preview'); // kayıt başlangıcından kaç gün sonra açılır
            $table->dateTime('available_at')->nullable()->after('drip_days');           // sabit açılış tarihi
            $table->dateTime('live_starts_at')->nullable()->after('available_at');      // tür = live
            $table->string('live_url', 500)->nullable()->after('live_starts_at');
        });

        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->timestamp('last_viewed_at')->nullable()->after('completed_at');
            $table->index(['user_id', 'last_viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'last_viewed_at']);
            $table->dropColumn('last_viewed_at');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn(['drip_days', 'available_at', 'live_starts_at', 'live_url']);
        });
    }
};
