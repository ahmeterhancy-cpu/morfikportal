<?php

namespace App\Actions\Quizzes;

use App\Enums\QuestionType;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Support\Facades\DB;

/**
 * Soru oluşturur/günceller. Mevcut seçenekler id ile yerinde güncellenir (geçmiş denemelerdeki
 * seçimler bozulmasın); formdan kalkan seçenekler silinir.
 */
class SaveQuizQuestion
{
    /**
     * @param  array{type: QuestionType, body: string, points: int, explanation: ?string}  $data
     * @param  list<array{id: ?int, body: string, is_correct: bool}>  $options
     */
    public function handle(Quiz $quiz, array $data, array $options, ?QuizQuestion $question = null): QuizQuestion
    {
        return DB::transaction(function () use ($quiz, $data, $options, $question) {
            if ($question) {
                $question->update($data);
            } else {
                $question = $quiz->questions()->create($data + ['sort_order' => (int) $quiz->questions()->max('sort_order') + 1]);
            }

            $existing = $question->options()->get()->keyBy('id');
            $keep = [];
            if ($data['type'] !== QuestionType::Open) {
                foreach (array_values($options) as $i => $row) {
                    $attrs = ['body' => $row['body'], 'is_correct' => $row['is_correct'], 'sort_order' => $i];
                    if ($row['id'] && $existing->has($row['id'])) {
                        $existing[$row['id']]->update($attrs);
                        $keep[] = $row['id'];
                    } else {
                        $keep[] = $question->options()->create($attrs)->id;
                    }
                }
            }
            $question->options()->whereNotIn('id', $keep ?: [0])->delete();

            return $question->load('options');
        });
    }

    /** Başka sınavdan soruları (seçenekleriyle) sona kopyalar. */
    public function copy(Quiz $target, iterable $questions): int
    {
        return DB::transaction(function () use ($target, $questions) {
            $order = (int) $target->questions()->max('sort_order');
            $count = 0;
            foreach ($questions as $source) {
                $copy = $target->questions()->create([
                    'type' => $source->type, 'body' => $source->body, 'points' => $source->points,
                    'explanation' => $source->explanation, 'sort_order' => ++$order,
                ]);
                foreach ($source->options()->orderBy('sort_order')->orderBy('id')->get() as $i => $option) {
                    $copy->options()->create(['body' => $option->body, 'is_correct' => $option->is_correct, 'sort_order' => $i]);
                }
                $count++;
            }

            return $count;
        });
    }
}
