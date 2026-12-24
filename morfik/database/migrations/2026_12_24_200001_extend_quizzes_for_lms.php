<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sınav genişletmesi: ayarlar, soru tipleri/puan, deneme süresi ve soru bazlı cevaplar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->text('description')->nullable()->after('title');
            $table->unsignedSmallInteger('time_limit_minutes')->nullable()->after('pass_score');
            $table->unsignedSmallInteger('max_attempts')->nullable()->after('time_limit_minutes'); // null = sınırsız
            $table->boolean('shuffle_questions')->default(false)->after('max_attempts');
            $table->boolean('shuffle_options')->default(false)->after('shuffle_questions');
            $table->string('show_answers', 20)->default('after_submit')->after('shuffle_options');
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->string('type', 20)->default('single')->after('quiz_id');
            $table->unsignedSmallInteger('points')->default(1)->after('body');
            $table->text('explanation')->nullable()->after('points');
        });

        Schema::table('quiz_options', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('is_correct');
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->string('status', 20)->default('graded')->after('user_id');
            $table->unsignedInteger('points_earned')->default(0)->after('score');
            $table->unsignedInteger('points_total')->default(0)->after('points_earned');
            $table->json('layout')->nullable()->after('answers'); // soru/seçenek sırası (karıştırma)
            $table->text('feedback')->nullable()->after('layout');
            $table->timestamp('started_at')->nullable()->after('feedback');
            $table->timestamp('expires_at')->nullable()->after('started_at');
            $table->foreignId('graded_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable()->after('graded_by');
            $table->index(['quiz_id', 'user_id', 'status']);
        });

        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_question_id')->constrained()->cascadeOnDelete();
            $table->json('selected_option_ids')->nullable();
            $table->text('text_answer')->nullable();
            $table->boolean('is_correct')->nullable();      // açık uçlu: değerlendirilene kadar null
            $table->unsignedInteger('points_awarded')->nullable(); // null = değerlendirme bekliyor
            $table->text('feedback')->nullable();
            $table->timestamps();
            $table->unique(['quiz_attempt_id', 'quiz_question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_answers');

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropIndex(['quiz_id', 'user_id', 'status']);
            $table->dropConstrainedForeignId('graded_by');
            $table->dropColumn(['status', 'points_earned', 'points_total', 'layout', 'feedback', 'started_at', 'expires_at', 'graded_at']);
        });

        Schema::table('quiz_options', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropColumn(['type', 'points', 'explanation']);
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['description', 'time_limit_minutes', 'max_attempts', 'shuffle_questions', 'shuffle_options', 'show_answers']);
        });
    }
};
