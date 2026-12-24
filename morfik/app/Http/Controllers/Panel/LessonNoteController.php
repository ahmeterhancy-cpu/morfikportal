<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\LessonNoteRequest;
use App\Models\Lesson;
use App\Models\LessonNote;
use App\Services\Learning\CourseAccess;
use Illuminate\Http\Request;

/** Ders notları: yalnız kursa erişimi olan öğrenci yazar; not yalnız sahibine aittir. */
class LessonNoteController extends Controller
{
    public function __construct(private CourseAccess $access) {}

    public function store(LessonNoteRequest $request, int $lesson)
    {
        $lesson = Lesson::with('course')->findOrFail($lesson);
        abort_unless($this->access->lessonOpen($request->user(), $lesson), 403);

        $note = $lesson->notes()->create(['user_id' => $request->user()->id] + $request->validated());

        return $this->done($request, $lesson, __('Not kaydedildi.'), $note, 201);
    }

    public function update(LessonNoteRequest $request, LessonNote $note)
    {
        abort_unless($note->user_id === $request->user()->id, 404);
        $note->update($request->validated());

        return $this->done($request, $note->lesson, __('Not güncellendi.'), $note);
    }

    public function destroy(Request $request, LessonNote $note)
    {
        abort_unless($note->user_id === $request->user()->id, 404);
        $lesson = $note->lesson;
        $note->delete();

        return $this->done($request, $lesson, __('Not silindi.'));
    }

    private function done(Request $request, Lesson $lesson, string $message, ?LessonNote $note = null, int $code = 200)
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'note' => $note?->only(['id', 'body', 'position_seconds'])], $code);
        }

        return redirect()->to(route('panel.watch', $lesson->course->slug).'?ders='.$lesson->id.'#notlar')->with('status', $message);
    }
}
