<?php

namespace App\Enums;

enum QuizAttemptStatus: string
{
    case InProgress = 'in_progress';
    case PendingReview = 'pending_review';
    case Graded = 'graded';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => __('Devam ediyor'),
            self::PendingReview => __('Değerlendirme bekliyor'),
            self::Graded => __('Puanlandı'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::InProgress => 'neutral',
            self::PendingReview => 'warning',
            self::Graded => 'brand',
        };
    }
}
