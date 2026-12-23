<?php

namespace App\Http\Requests\Admin;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Soru + seçenekler tek formda: options[i] metin, option_ids[i] mevcut seçenek id'si,
 * correct = doğru seçeneğin sırası (tek seçim / doğru-yanlış) veya sıraları dizisi (çoklu seçim).
 */
class QuizQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['type' => $this->input('type') ?: QuestionType::Single->value, 'points' => $this->input('points') ?: 1]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(QuestionType::class)],
            'body' => ['required', 'string', 'max:2000'],
            'points' => ['required', 'integer', 'min:1', 'max:100'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'options' => ['nullable', 'array', 'max:10'],
            'options.*' => ['nullable', 'string', 'max:500'],
            'option_ids' => ['nullable', 'array'],
            'option_ids.*' => ['nullable', 'integer'],
            'correct' => ['nullable'],
        ];
    }

    public function attributes(): array
    {
        return ['type' => __('soru tipi'), 'body' => __('soru'), 'points' => __('puan'), 'explanation' => __('açıklama'), 'options' => __('seçenekler'), 'correct' => __('doğru seçenek')];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->questionType() === QuestionType::Open) {
                return;
            }
            $options = $this->optionRows();
            $correct = collect($options)->where('is_correct', true);

            if ($this->questionType() === QuestionType::Multiple) {
                if (count($options) < 2 || $correct->isEmpty()) {
                    $validator->errors()->add('options', __('En az iki seçenek girin ve en az bir doğru seçenek işaretleyin.'));
                }
            } elseif ($this->questionType() === QuestionType::Single && (count($options) < 2 || $correct->count() !== 1)) {
                $validator->errors()->add('options', __('En az iki seçenek girin ve doğru seçeneği dolu bir seçenek olarak işaretleyin.'));
            } elseif ($this->questionType() === QuestionType::TrueFalse && $correct->count() !== 1) {
                $validator->errors()->add('options', __('Doğru cevabı seçin.'));
            }
        }];
    }

    public function questionType(): QuestionType
    {
        return QuestionType::tryFrom((string) $this->input('type')) ?? QuestionType::Single;
    }

    /**
     * Boş seçenekler atlanır; doğru işareti boş seçeneğe düşerse geçersiz kalır.
     *
     * @return list<array{id: ?int, body: string, is_correct: bool}>
     */
    public function optionRows(): array
    {
        $type = $this->questionType();
        if ($type === QuestionType::Open) {
            return [];
        }

        $correct = collect(is_array($this->input('correct')) ? $this->input('correct') : [$this->input('correct')])
            ->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (int) $v)->all();
        $ids = (array) $this->input('option_ids', []);

        if ($type === QuestionType::TrueFalse) {
            $texts = [__('Doğru'), __('Yanlış')];
            $correct = array_slice($correct, 0, 1);
        } else {
            $texts = array_map(fn ($o) => trim((string) $o), array_values((array) $this->input('options', [])));
            if ($type === QuestionType::Single) {
                $correct = array_slice($correct, 0, 1);
            }
        }

        $rows = [];
        foreach ($texts as $i => $text) {
            if ($text === '') {
                continue;
            }
            $rows[] = ['id' => isset($ids[$i]) && is_numeric($ids[$i]) ? (int) $ids[$i] : null, 'body' => $text, 'is_correct' => in_array($i, $correct, true)];
        }

        return $rows;
    }
}
