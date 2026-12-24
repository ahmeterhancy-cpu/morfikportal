<?php

namespace App\Http\Requests\Panel;

use App\Models\Course;
use App\Services\Learning\CourseAccess;
use Illuminate\Foundation\Http\FormRequest;

/** Panel › Soru & Cevap: yalnız erişimi olan eğitim için soru. */
class QuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = Course::find($this->integer('course_id'));

        return $this->user() && (! $course || app(CourseAccess::class)->canAccess($this->user(), $course));
    }

    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'lesson_id' => ['nullable', 'integer'],
            'body' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['course_id' => 'eğitim', 'lesson_id' => 'ders', 'body' => 'soru'];
    }

    public function course(): Course
    {
        return Course::findOrFail($this->integer('course_id'));
    }
}
