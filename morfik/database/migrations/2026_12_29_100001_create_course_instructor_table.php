<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Çoklu eğitmen: kursun eğitmenleri (sıralı; ilk = sorumlu, courses.instructor_id ile eş tutulur).
 * share_pct: eğitmen payının bu kişiye düşen yüzdesi; hepsi boşsa eşit bölünür.
 * Mevcut her kursun eğitmeni tek satır olarak aktarılır.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_instructor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('share_pct')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
            $table->index(['user_id', 'course_id']);
        });

        $now = now();
        DB::table('courses')->whereNotNull('instructor_id')->orderBy('id')->select(['id', 'instructor_id'])
            ->chunk(500, function ($rows) use ($now) {
                DB::table('course_instructor')->insertOrIgnore($rows->map(fn ($r) => [
                    'course_id' => $r->id, 'user_id' => $r->instructor_id, 'share_pct' => null, 'sort_order' => 0,
                    'created_at' => $now, 'updated_at' => $now,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_instructor');
    }
};
