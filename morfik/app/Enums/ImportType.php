<?php

namespace App\Enums;

use App\Models\Course;
use App\Models\User;
use App\Services\Imports\CourseImporter;
use App\Services\Imports\Importer;
use App\Services\Imports\QuizQuestionImporter;
use App\Services\Imports\UserImporter;

/** Yönetim › İçe aktar: CSV/XLSX ile toplu kayıt türleri. Değer URL parçasıdır. */
enum ImportType: string
{
    case Courses = 'kurslar';
    case QuizQuestions = 'sinav-sorulari';
    case Users = 'kullanicilar';

    public function label(): string
    {
        return match ($this) {
            self::Courses => __('Kurslar ve müfredat'),
            self::QuizQuestions => __('Sınav soruları'),
            self::Users => __('Kullanıcılar'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Courses => __('Her satır bir ders: kurs, bölüm ve ders bilgileri. Kurslar taslak olarak açılır, adresiyle eşleşen kurs güncellenir.'),
            self::QuizQuestions => __('Seçilen sınava soru ekler; aynı metinli soru güncellenir.'),
            self::Users => __('Hesap açar veya ad/telefon günceller, isteğe bağlı kurs erişimi verir.'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Courses => 'book',
            self::QuizQuestions => 'help',
            self::Users => 'users',
        };
    }

    public function importer(): Importer
    {
        return app(match ($this) {
            self::Courses => CourseImporter::class,
            self::QuizQuestions => QuizQuestionImporter::class,
            self::Users => UserImporter::class,
        });
    }

    /** Kurs ve soru: yönetici + eğitmen (eğitmen yalnız kendi kurs/sınavına; satır/sınav bazında Policy). Kullanıcı: yalnız yönetici. */
    public function allows(User $user): bool
    {
        return match ($this) {
            self::Courses => $user->can('create', Course::class),
            self::QuizQuestions => $user->hasAnyRole([Role::Admin->value, Role::Instructor->value]),
            self::Users => $user->hasRole(Role::Admin->value),
        };
    }
}
