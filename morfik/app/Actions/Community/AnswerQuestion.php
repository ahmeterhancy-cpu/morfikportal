<?php

namespace App\Actions\Community;

use App\Enums\ReviewStatus;
use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Notifications\Transactional;

/** Soruyu yanıtla: yanıt yazılınca soru yayına girer ve soran öğrenciye (kuyrukta) bildirim gider. */
class AnswerQuestion
{
    public function handle(Question $question, User $by, string $body): Answer
    {
        $answer = $question->answers()->create(['user_id' => $by->id, 'body' => trim($body)]);
        $question->update(['status' => ReviewStatus::Approved]);

        $question->loadMissing(['user', 'course']);
        if ($question->user && $question->user_id !== $by->id && ! $question->user->trashed()) {
            $question->user->notify(new Transactional('question_answered', __('Sorunuz yanıtlandı: :c', ['c' => $question->course->title]), [
                __(':c eğitimindeki sorunuza yanıt geldi.', ['c' => $question->course->title]),
                '"'.str($question->body)->limit(160).'"',
            ], [__('Soru & Cevap'), url('/panel/sorularim?soru='.$question->id)]));
        }

        return $answer;
    }
}
