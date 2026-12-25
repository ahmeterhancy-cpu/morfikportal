<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Eğitimle birebir görüşme hakkı: kursa erişen öğrenci N görüşme hakkı alır (consulting_credits, course_id dolu,
 * paket boş). Eğitmen profili: "profilimde randevu al" anahtarı.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedTinyInteger('meeting_credits')->default(0)->after('default_capacity');   // 0 = yok
            $table->unsignedSmallInteger('meeting_minutes')->nullable()->after('meeting_credits');
            $table->string('meeting_instructors', 10)->default('all')->after('meeting_minutes');     // all | lead
            $table->unsignedSmallInteger('meeting_validity_days')->nullable()->after('meeting_instructors'); // null = süresiz
        });

        Schema::table('consulting_credits', function (Blueprint $table) {
            $table->foreignId('consulting_package_id')->nullable()->change();
            $table->foreignId('course_id')->nullable()->after('consulting_package_id')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('course_id'); // kurs hakkında görüşme süresi
        });

        Schema::table('instructor_profiles', function (Blueprint $table) {
            $table->boolean('accepts_bookings')->default(true)->after('is_featured');
        });
    }

    public function down(): void
    {
        // Paketsiz (kurs) haklar eski şemada tutulamaz
        $ids = DB::table('consulting_credits')->whereNull('consulting_package_id')->pluck('id');
        DB::table('appointments')->whereIn('consulting_credit_id', $ids)->update(['consulting_credit_id' => null]);
        DB::table('consulting_credits')->whereIn('id', $ids)->delete();

        Schema::table('consulting_credits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
            $table->dropColumn('duration_minutes');
        });
        Schema::table('consulting_credits', function (Blueprint $table) {
            $table->foreignId('consulting_package_id')->nullable(false)->change();
        });
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['meeting_credits', 'meeting_minutes', 'meeting_instructors', 'meeting_validity_days']));
        Schema::table('instructor_profiles', fn (Blueprint $table) => $table->dropColumn('accepts_bookings'));
    }
};
