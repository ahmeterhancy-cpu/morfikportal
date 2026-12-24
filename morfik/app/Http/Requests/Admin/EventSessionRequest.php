<?php

namespace App\Http\Requests\Admin;

use App\Services\Events\SessionDays;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Oturum formu. Günler `days[i][date|start|end|label|id]` ile gelir (1..31 gün);
 * gün listesi yoksa eski biçim `starts_at` / `ends_at` tek gün sayılır. Yetki: CoursePolicy::update.
 */
class EventSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course') ?? $this->route('session')?->course;

        return $course && $this->user()->can('update', $course);
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:200'],
            'days' => ['nullable', 'array', 'min:1', 'max:'.SessionDays::MAX_DAYS],
            'days.*.id' => ['nullable', 'integer'],
            'days.*.date' => ['required', 'date_format:Y-m-d'],
            'days.*.start' => ['required', 'date_format:H:i'],
            'days.*.end' => ['required', 'date_format:H:i'],
            'days.*.label' => ['nullable', 'string', 'max:120'],
            'starts_at' => ['required_without:days', 'nullable', 'date'],
            'ends_at' => ['required_without:days', 'nullable', 'date', 'after:starts_at'],
            'venue' => ['nullable', 'string', 'max:200'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'price' => ['nullable', 'string', 'max:20'],
            'meeting_url' => ['nullable', 'url:https,http', 'max:255'],
            'min_attendance_days' => ['nullable', 'integer', 'min:1', 'max:'.SessionDays::MAX_DAYS],
        ];
    }

    public function attributes(): array
    {
        return [
            'starts_at' => 'başlangıç', 'ends_at' => 'bitiş', 'capacity' => 'kontenjan', 'meeting_url' => 'toplantı bağlantısı',
            'days.*.date' => 'gün tarihi', 'days.*.start' => 'başlangıç saati', 'days.*.end' => 'bitiş saati', 'min_attendance_days' => 'sertifika için gün',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Saat alanı bazı tarayıcılarda saniyeli gelir (10:00:00)
        if (is_array($this->input('days'))) {
            $this->merge(['days' => array_values(array_map(function ($d) {
                foreach (['start', 'end'] as $k) {
                    if (isset($d[$k]) && is_string($d[$k]) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $d[$k])) {
                        $d[$k] = substr($d[$k], 0, 5);
                    }
                }

                return $d;
            }, array_filter($this->input('days'), 'is_array')))]);
        }
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) $this->input('days', []) as $i => $d) {
                if (! empty($d['start']) && ! empty($d['end']) && $d['end'] <= $d['start']) {
                    $validator->errors()->add("days.$i.end", __('Bitiş saati başlangıçtan sonra olmalı.'));
                }
            }
        }];
    }

    /**
     * Gün satırları (sıralı). Eski biçimde tek gün; `$firstDayId` mevcut ilk günün kimliği (yoklaması korunur).
     *
     * @return list<array{id: int|null, starts_at: Carbon, ends_at: Carbon, label: string|null}>
     */
    public function dayRows(?int $firstDayId = null): array
    {
        if (is_array($this->validated('days'))) {
            return array_map(fn ($d) => [
                'id' => isset($d['id']) ? (int) $d['id'] : null,
                'starts_at' => Carbon::parse($d['date'].' '.$d['start']),
                'ends_at' => Carbon::parse($d['date'].' '.$d['end']),
                'label' => filled($d['label'] ?? null) ? trim($d['label']) : null,
            ], $this->validated('days'));
        }

        return [['id' => $firstDayId, 'starts_at' => Carbon::parse($this->validated('starts_at')), 'ends_at' => Carbon::parse($this->validated('ends_at')), 'label' => null]];
    }

    /** Oturum alanları (başlangıç/bitiş günlerden hesaplanır). */
    public function sessionData(): array
    {
        $rows = $this->dayRows();
        usort($rows, fn ($a, $b) => $a['starts_at'] <=> $b['starts_at']);

        return [
            'title' => $this->validated('title'),
            'starts_at' => $rows[0]['starts_at'],
            'ends_at' => end($rows)['ends_at'],
            'venue' => $this->validated('venue'),
            'meeting_url' => $this->validated('meeting_url'),
            'capacity' => $this->validated('capacity'),
            'price' => filled($this->validated('price')) ? Money::parse($this->validated('price')) : null,
            'waitlist_enabled' => $this->boolean('waitlist_enabled'),
            'min_attendance_days' => $this->validated('min_attendance_days'),
        ];
    }
}
