<?php

namespace App\Http\Requests\Admin;

use App\Models\Course;
use App\Services\Courses\CourseSteps;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

/** Kurs Oluşturucu: yalnız gönderilen adımın alanları doğrulanır. Yetki denetleyicide (Policy). */
class CourseStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function step(): string
    {
        return (string) ($this->route('step') ?: 'temel');
    }

    public function course(): ?Course
    {
        $course = $this->route('course');

        return $course instanceof Course ? $course : null;
    }

    public function intent(): string
    {
        // Adım sekmesine tıklama: name="goto" (intent yok)
        $intent = (string) $this->input('intent', $this->filled('goto') ? 'goto' : 'save');

        return in_array($intent, ['save', 'next', 'prev', 'goto', 'publish', 'unpublish', 'autosave'], true) ? $intent : 'save';
    }

    /** Yayınla düğmesi veya 5. adımda durum "Yayında" seçilip kaydedilmesi. */
    public function publishing(): bool
    {
        return $this->intent() === 'publish'
            || ($this->step() === 'yayin' && $this->input('status') === 'published' && $this->course()?->status?->value !== 'published');
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        switch ($this->step()) {
            case 'temel':
                $clean = fn ($rows) => array_values(array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) $rows), fn ($v) => is_string($v) && $v !== ''));
                $merge = [
                    'outcomes' => $clean($this->input('outcomes', [])),
                    'requirements' => $clean($this->input('requirements', [])),
                    'faq' => array_values(array_filter(array_map(
                        fn ($row) => is_array($row) ? ['q' => trim((string) ($row['q'] ?? '')), 'a' => trim((string) ($row['a'] ?? ''))] : null,
                        (array) $this->input('faq', [])
                    ), fn ($row) => $row && ($row['q'] !== '' || $row['a'] !== ''))),
                    'slug' => $this->filled('slug') ? trim((string) $this->input('slug')) : null,
                ];
                foreach (['category_id', 'instructor_id', 'level', 'duration_minutes', 'prerequisite_course_id'] as $f) {
                    if (! $this->filled($f)) {
                        $merge[$f] = null;
                    }
                }
                break;
            case 'fiyat':
                foreach (['price', 'compare_price'] as $f) {
                    $merge[$f] = $this->filled($f) ? Money::parse((string) $this->input($f)) : null;
                }
                foreach (['access_months', 'default_capacity'] as $f) {
                    if (! $this->filled($f)) {
                        $merge[$f] = null;
                    }
                }
                $merge['pricing'] = $this->input('pricing', 'paid');
                break;
            case 'sertifika':
                if (! $this->filled('certificate_template_id')) {
                    $merge['certificate_template_id'] = null;
                }
                break;
            case 'yayin':
                foreach (['published_at', 'sort_order', 'status'] as $f) {
                    if (! $this->filled($f)) {
                        $merge[$f] = null;
                    }
                }
                break;
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        $rules = CourseSteps::rules($this->step(), $this->course(), $this->user(), $this->publishing() && $this->step() !== 'mufredat', $this->all());
        unset($rules['curriculum']); // müfredat yayında modelden denetlenir

        return $rules;
    }

    public function attributes(): array
    {
        return CourseSteps::attributes();
    }
}
