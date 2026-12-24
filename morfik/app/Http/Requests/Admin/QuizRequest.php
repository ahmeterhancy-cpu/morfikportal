<?php

namespace App\Http\Requests\Admin;

use App\Enums\QuizShowAnswers;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Sınav ayarları (oluşturma ve güncelleme). Yetki denetleyicide Policy ile. */
class QuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['time_limit_minutes', 'max_attempts', 'lesson_id'] as $key) {
            if ($this->input($key) === '' || $this->input($key) === '0') {
                $this->merge([$key => null]);
            }
        }
    }

    public function rules(): array
    {
        $creating = $this->routeIs('admin.quizzes.store');

        return [
            'course_id' => [$creating ? 'required' : 'prohibited', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'pass_score' => ['required', 'integer', 'min:1', 'max:100'],
            'lesson_id' => ['nullable', 'integer'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options' => ['sometimes', 'boolean'],
            'show_answers' => ['sometimes', Rule::enum(QuizShowAnswers::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'course_id' => __('kurs'), 'title' => __('sınav adı'), 'description' => __('açıklama'), 'pass_score' => __('geçme notu'),
            'time_limit_minutes' => __('süre'), 'max_attempts' => __('deneme hakkı'), 'show_answers' => __('cevap gösterimi'),
        ];
    }

    /** Kaydedilecek alanlar; ders yalnız sınavın kursundaysa bağlanır. */
    public function settings(\App\Models\Course $course): array
    {
        $data = $this->safe()->except(['course_id']);
        $data['lesson_id'] = $course->lessons()->whereKey($data['lesson_id'] ?? 0)->value('lessons.id');
        foreach (['shuffle_questions', 'shuffle_options'] as $flag) {
            if ($this->has($flag)) {
                $data[$flag] = $this->boolean($flag);
            }
        }

        return $data;
    }
}
