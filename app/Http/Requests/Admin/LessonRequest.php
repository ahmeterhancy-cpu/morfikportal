<?php

namespace App\Http\Requests\Admin;

use App\Enums\LessonType;
use App\Enums\VideoProviderType;
use App\Models\Lesson;
use App\Support\Html;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Ders ekleme/güncelleme. Hızlı düzenlemede (?hizli) yalnız gönderilen alanlar doğrulanır ve yazılır. */
class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('update', $this->route('course'));
    }

    public function quick(): bool
    {
        return $this->routeIs('admin.curriculum.lesson.quick');
    }

    public function rules(): array
    {
        $course = $this->route('course');
        $req = $this->quick() ? 'sometimes' : 'required';

        return [
            'title' => [$req, 'string', 'max:200'],
            'type' => [$req, Rule::enum(LessonType::class)],
            'section_id' => ['sometimes', 'nullable', 'integer', Rule::exists('course_sections', 'id')->where('course_id', $course->id)],
            'video_provider' => ['nullable', Rule::enum(VideoProviderType::class)],
            'video_ref' => ['nullable', 'string', 'max:200'],
            'duration' => ['nullable', 'string', 'max:10'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1000'], // eski form alanı
            'content' => ['nullable', 'string', 'max:100000'],
            'drip_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'available_at' => ['nullable', 'date'],
            'live_starts_at' => ['nullable', 'date'],
            'live_url' => ['nullable', 'url:https', 'max:500'],
            'is_preview' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->filled('duration') && Lesson::parseDuration($this->input('duration')) === null) {
                $v->errors()->add('duration', __('Süreyi 12, 12:30 veya 1:02:30 biçiminde yazın.'));
            }
        }];
    }

    public function attributes(): array
    {
        return ['title' => 'ders adı', 'type' => 'tür', 'section_id' => 'bölüm', 'video_ref' => 'video kimliği', 'duration' => 'süre', 'drip_days' => 'açılış günü', 'available_at' => 'açılış tarihi', 'live_starts_at' => 'canlı ders zamanı', 'live_url' => 'canlı ders bağlantısı', 'content' => 'içerik'];
    }

    /** Doğrulanmış veriyi ders sütunlarına çevirir. */
    public function lessonData(): array
    {
        $d = $this->validated();
        $out = [];

        foreach (['title', 'type', 'section_id', 'video_provider', 'video_ref', 'drip_days', 'available_at', 'live_starts_at', 'live_url'] as $key) {
            if (array_key_exists($key, $d) || ! $this->quick()) {
                $out[$key] = ($d[$key] ?? null) === '' ? null : ($d[$key] ?? null);
            }
        }
        if (! array_key_exists('section_id', $d)) {
            unset($out['section_id']); // bölüm yalnız açıkça seçilince değişir
        }
        if (array_key_exists('content', $d) || ! $this->quick()) {
            $out['content'] = Html::clean($d['content'] ?? null);
        }
        if (array_key_exists('duration', $d)) {
            $out['duration_seconds'] = (int) Lesson::parseDuration($d['duration']);
        } elseif (array_key_exists('duration_minutes', $d)) {
            $out['duration_seconds'] = (int) $d['duration_minutes'] * 60;
        } elseif (! $this->quick()) {
            $out['duration_seconds'] = 0;
        }
        if ($this->has('is_preview') || ! $this->quick()) {
            $out['is_preview'] = $this->boolean('is_preview');
        }
        if (array_key_exists('drip_days', $out) && $out['drip_days'] !== null) {
            $out['drip_days'] = (int) $out['drip_days'] ?: null;
        }

        return $out;
    }
}
