<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Çok günlü oturum: oturumun 1..N günü (event_session_days) ve gün bazlı yoklama.
 * Mevcut her oturum tek güne, mevcut yoklama o güne taşınır. Sertifika eşiği: min_attendance_days (boş = tüm günler).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_session_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_session_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('label', 120)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['course_session_id', 'starts_at']);
            $table->index('starts_at');
        });

        Schema::table('course_sessions', function (Blueprint $table) {
            $table->unsignedTinyInteger('min_attendance_days')->nullable()->after('waitlist_enabled');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('event_session_day_id')->nullable()->after('ticket_id')->constrained('event_session_days')->cascadeOnDelete();
        });

        // Önce yeni bileşik benzersiz dizin (ticket_id başta: MySQL'de yabancı anahtar dizini olarak da yeter), sonra eskisi kalkar
        Schema::table('attendances', function (Blueprint $table) {
            $table->unique(['ticket_id', 'event_session_day_id'], 'attendances_ticket_day_unique');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_ticket_id_unique');
        });

        $now = now();
        DB::table('course_sessions')->orderBy('id')->chunkById(200, function ($sessions) use ($now) {
            foreach ($sessions as $s) {
                $dayId = DB::table('event_session_days')->insertGetId([
                    'course_session_id' => $s->id, 'starts_at' => $s->starts_at, 'ends_at' => $s->ends_at,
                    'label' => null, 'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $ticketIds = DB::table('tickets')->where('course_session_id', $s->id)->pluck('id');
                if ($ticketIds->isNotEmpty()) {
                    DB::table('attendances')->whereIn('ticket_id', $ticketIds)->update(['event_session_day_id' => $dayId]);
                }
            }
        });
    }

    public function down(): void
    {
        // Bilet başına tek yoklama kalır (ilk kayıt), sonra eski benzersiz dizin geri gelir
        $keep = DB::table('attendances')->selectRaw('min(id) as id')->groupBy('ticket_id')->pluck('id');
        DB::table('attendances')->whereNotIn('id', $keep)->delete();

        Schema::table('attendances', function (Blueprint $table) {
            $table->unique('ticket_id', 'attendances_ticket_id_unique');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_ticket_day_unique');
            $table->dropConstrainedForeignId('event_session_day_id');
        });
        Schema::table('course_sessions', fn (Blueprint $table) => $table->dropColumn('min_attendance_days'));
        Schema::dropIfExists('event_session_days');
    }
};
