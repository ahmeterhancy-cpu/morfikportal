<?php

namespace App\Services\Imports;

use App\Actions\Quizzes\SaveQuizQuestion;
use App\Enums\ImportRowStatus;
use App\Enums\QuestionType;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Seçilen sınava soru: tip, soru, A–F seçenekleri, doğru ("B" veya "A,C"), puan, açıklama.
 * Sınavda aynı metinli soru varsa güncellenir (seçenekler sırayla yerinde; geçmiş denemeler bozulmaz).
 */
class QuizQuestionImporter extends Importer
{
    private const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

    public function __construct(private SaveQuizQuestion $saver) {}

    public function columns(): array
    {
        $columns = [
            'type' => ['label' => 'Tip', 'aliases' => ['tür', 'soru tipi', 'soru türü', 'type', 'question type']],
            'question' => ['label' => 'Soru', 'aliases' => ['soru metni', 'question', 'body', 'text']],
        ];
        foreach (self::LETTERS as $l) {
            $lower = strtolower($l);
            $columns['option_'.$lower] = ['label' => $l, 'aliases' => ["seçenek {$l}", "şık {$l}", "{$l} şıkkı", "option {$l}", "cevap {$l}", "secenek_{$lower}"]];
        }

        return $columns + [
            'correct' => ['label' => 'Doğru', 'aliases' => ['doğru cevap', 'doğru şık', 'cevap', 'correct', 'answer', 'correct answer']],
            'points' => ['label' => 'Puan', 'aliases' => ['points', 'score', 'point']],
            'explanation' => ['label' => 'Açıklama', 'aliases' => ['explanation', 'çözüm', 'not']],
        ];
    }

    public function requiredColumns(): array
    {
        return [['question']];
    }

    public function previewColumns(): array
    {
        return ['question' => __('Soru'), 'type' => __('Tip'), 'options' => __('Seçenek'), 'correct' => __('Doğru'), 'points' => __('Puan')];
    }

    public function sample(): array
    {
        return [
            ['Tip', 'Soru', 'A', 'B', 'C', 'D', 'E', 'F', 'Doğru', 'Puan', 'Açıklama'],
            [
                ['tek', 'Türkiye\'nin başkenti neresidir?', 'İstanbul', 'Ankara', 'İzmir', 'Bursa', '', '', 'B', '1', 'Ankara 1923\'ten beri başkenttir.'],
                ['çok', 'Hangileri asal sayıdır?', '2', '4', '5', '9', '', '', 'A,C', '2', ''],
                ['doğru-yanlış', 'Deniz seviyesinde su 100 °C\'de kaynar.', '', '', '', '', '', '', 'D', '1', ''],
                ['açık', 'Bu bölümde öğrendiklerinizi kısaca özetleyin.', '', '', '', '', '', '', '', '5', ''],
            ],
        ];
    }

    protected function analyze(array $rows, User $actor, array $context): void
    {
        /** @var Quiz $quiz */
        $quiz = $context['quiz'];
        $existing = $quiz->sortedQuestions()->keyBy(fn ($q) => $this->norm($q->body));
        $seen = [];

        foreach ($rows as $row) {
            $body = $row->get('question');
            if ($body === '') {
                $row->fail(__('Soru metni boş.'));
            } elseif (mb_strlen($body) > 2000) {
                $row->fail(__('Soru en çok 2000 karakter olabilir.'));
            }

            $texts = [];
            foreach (self::LETTERS as $l) {
                $texts[$l] = $row->get('option_'.strtolower($l));
                if (mb_strlen($texts[$l]) > 500) {
                    $row->fail(__(':l seçeneği en çok 500 karakter olabilir.', ['l' => $l]));
                }
            }
            $filled = array_filter($texts, fn ($t) => $t !== '');
            $correct = array_map(fn ($v) => mb_strtoupper(Str::ascii($v, 'tr')), ImportValue::list($row->get('correct')));

            $type = $this->type($row->get('type'), $correct, $filled);
            if (! $type) {
                $row->fail(__('Soru tipi tanınmadı: :v (tek, çok, doğru-yanlış, açık)', ['v' => $row->get('type')]));
            }

            $points = $row->get('points') === '' ? 1 : (ctype_digit($row->get('points')) ? (int) $row->get('points') : 0);
            if ($points < 1 || $points > 100) {
                $row->fail(__('Puan 1–100 arası bir tam sayı olmalı.'));
            }
            if (mb_strlen($row->get('explanation')) > 2000) {
                $row->fail(__('Açıklama en çok 2000 karakter olabilir.'));
            }

            $options = $type ? $this->options($row, $type, $texts, $filled, $correct) : [];

            $key = $this->norm($body);
            if ($body !== '' && isset($seen[$key])) {
                $row->fail(__('Bu soru dosyada iki kez geçiyor (satır :n).', ['n' => $seen[$key]]));
            }
            $seen[$key] = $row->line;

            $question = $body !== '' ? $existing->get($key) : null;
            if ($question) {
                $row->status = ImportRowStatus::Update;
                $ids = $question->options->pluck('id')->values();
                foreach ($options as $i => &$option) {
                    $option['id'] = $ids[$i] ?? null; // sırayla yerinde güncelle
                }
                unset($option);
            }

            $row->plan = [
                'question' => $question,
                'data' => ['type' => $type, 'body' => $body, 'points' => $points, 'explanation' => $row->get('explanation') ?: null],
                'options' => $options,
            ];
            $row->cells = [
                'question' => Str::limit($body, 90),
                'type' => $type?->label(),
                'options' => $type && $type->hasOptions() ? (string) count($options) : '—',
                'correct' => implode(', ', array_map(fn ($o) => $o['body'], array_filter($options, fn ($o) => $o['is_correct']))) ?: null,
                'points' => (string) $points,
            ];
        }
    }

    private function type(string $raw, array $correct, array $filled): ?QuestionType
    {
        if ($raw === '') {
            return match (true) {
                count($correct) > 1 => QuestionType::Multiple,
                $filled === [] && $correct === [] => QuestionType::Open,
                default => QuestionType::Single,
            };
        }
        $value = ImportValue::choice($raw, [
            'single' => ['tek', 'tek seçim', 'tek seçimli', 'çoktan seçmeli', 'test', 'radio'],
            'multiple' => ['çok', 'çoklu', 'çoklu seçim', 'çok seçimli', 'birden fazla', 'checkbox'],
            'true_false' => ['doğru-yanlış', 'doğru yanlış', 'dy', 'd/y', 'evet-hayır', 'true/false', 'truefalse', 'tf'],
            'open' => ['açık', 'açık uçlu', 'klasik', 'yazılı', 'open ended', 'essay', 'text'],
        ]);

        return $value ? QuestionType::from($value) : null;
    }

    /** @return list<array{id: ?int, body: string, is_correct: bool}> */
    private function options(ImportRow $row, QuestionType $type, array $texts, array $filled, array $correct): array
    {
        if ($type === QuestionType::Open) {
            if ($filled !== []) {
                $row->warn(__('Açık uçlu soruda seçenekler yok sayıldı.'));
            }

            return [];
        }

        if ($type === QuestionType::TrueFalse) {
            $answer = ImportValue::choice($correct[0] ?? '', ['0' => ['d', 'doğru', 'dogru', 'a', 'true', 't', 'evet', 'e'], '1' => ['y', 'yanlış', 'yanlis', 'b', 'false', 'f', 'hayır', 'h']]);
            if ($answer === null || count($correct) !== 1) {
                $row->fail(__('Doğru/Yanlış sorusunda doğru cevaba D veya Y yazın.'));
            }

            return [
                ['id' => null, 'body' => __('Doğru'), 'is_correct' => $answer === '0'],
                ['id' => null, 'body' => __('Yanlış'), 'is_correct' => $answer === '1'],
            ];
        }

        foreach ($correct as $letter) {
            if (! in_array($letter, self::LETTERS, true)) {
                $row->fail(__('Doğru cevap A–F harfleriyle yazılmalı: :v', ['v' => $letter]));
            } elseif (! isset($filled[$letter])) {
                $row->fail(__('Doğru cevap boş bir seçeneği gösteriyor: :v', ['v' => $letter]));
            }
        }
        if (count($filled) < 2) {
            $row->fail(__('En az iki seçenek girin.'));
        }
        $hits = count(array_intersect(array_keys($filled), $correct));
        if ($type === QuestionType::Single && $hits !== 1) {
            $row->fail(__('Tek seçimli soruda bir doğru cevap olmalı.'));
        } elseif ($type === QuestionType::Multiple && $hits < 1) {
            $row->fail(__('En az bir doğru cevap yazın.'));
        }

        $options = [];
        foreach ($filled as $letter => $text) {
            $options[] = ['id' => null, 'body' => $text, 'is_correct' => in_array($letter, $correct, true)];
        }

        return $options;
    }

    private function norm(string $text): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($text)) ?? $text);
    }

    protected function write(array $rows, User $actor, array $context, array $options): ImportResult
    {
        $result = new ImportResult;
        foreach ($rows as $row) {
            $this->saver->handle($context['quiz'], $row->plan['data'], $row->plan['options'], $row->plan['question']);
            $result->add($row->plan['question'] ? __('Güncellenen soru') : __('Eklenen soru'));
        }

        return $result;
    }
}
