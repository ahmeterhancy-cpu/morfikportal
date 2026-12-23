<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kurs oluşturucu alanları: tanıtım videosu, kazanımlar, gereksinimler, SSS, erişim süresi, ön koşul kurs. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('intro_video_url', 500)->nullable()->after('cover_path');
            $table->json('outcomes')->nullable()->after('description');
            $table->json('requirements')->nullable()->after('outcomes');
            $table->json('faq')->nullable()->after('requirements');
            $table->unsignedSmallInteger('access_months')->nullable()->after('price'); // null = ömür boyu
            $table->foreignId('prerequisite_course_id')->nullable()->after('instructor_id')->constrained('courses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prerequisite_course_id');
            $table->dropColumn(['intro_video_url', 'outcomes', 'requirements', 'faq', 'access_months']);
        });
    }
};
