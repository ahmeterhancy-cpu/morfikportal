<?php

namespace App\Http\Requests\Admin;

use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalendarEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('calendarEvent');

        return $event instanceof CalendarEvent ? $this->user()->can('update', $event) : $this->user()->can('create', CalendarEvent::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'type' => ['required', Rule::enum(CalendarEventType::class)],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'location' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'başlık', 'type' => 'tür', 'starts_at' => 'başlangıç', 'ends_at' => 'bitiş', 'location' => 'yer', 'notes' => 'not'];
    }

    public function eventData(): array
    {
        return $this->safe()->only(['title', 'type', 'starts_at', 'ends_at', 'location', 'notes']);
    }
}
