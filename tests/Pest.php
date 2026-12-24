<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/** Öğrenci olarak sınavı başlatıp verilen cevaplarla gönderir; son denemeyi döner. */
function takeQuiz($test, \App\Models\Quiz $quiz, array $answers): \App\Models\QuizAttempt
{
    $test->post(route('panel.quizzes.start', $quiz))->assertRedirect();
    $attempt = \App\Models\QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', auth()->id())->latest('id')->firstOrFail();
    $test->post(route('panel.quizzes.submit', $attempt), ['answers' => $answers])->assertRedirect();

    return $attempt->fresh();
}
