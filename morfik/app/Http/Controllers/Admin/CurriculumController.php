<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LessonType;
use App\Enums\VideoProviderType;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Support\Html;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CurriculumController extends Controller
{
    public function show(Course $course)
    {
        $this->authorize('update', $course);
        abort_unless($course->type->value === 'online', 404);

        return view('admin.courses.curriculum', ['course' => $course->load(['sections.lessons.attachments'])]);
    }

    public function storeSection(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $data = $request->validate(['title' => ['required', 'string', 'max:200']], [], ['title' => 'bölüm adı']);

        $course->sections()->create($data + ['sort_order' => (int) $course->sections()->max('sort_order') + 1]);

        return back()->with('status', __('Bölüm eklendi.'));
    }

    public function updateSection(Request $request, Course $course, CourseSection $section)
    {
        $this->owns($course, $section->course_id);
        $section->update($request->validate(['title' => ['required', 'string', 'max:200']]));

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroySection(Course $course, CourseSection $section)
    {
        $this->owns($course, $section->course_id);
        $section->lessons()->delete();
        $section->delete();

        return back()->with('status', __('Bölüm silindi.'));
    }

    public function storeLesson(Request $request, Course $course, CourseSection $section)
    {
        $this->owns($course, $section->course_id);

        $lesson = $course->lessons()->create($this->lessonData($request) + [
            'section_id' => $section->id,
            'sort_order' => (int) $course->lessons()->max('sort_order') + 1,
        ]);

        return back()->with('status', __('Ders eklendi: :t', ['t' => $lesson->title]));
    }

    public function updateLesson(Request $request, Course $course, Lesson $lesson)
    {
        $this->owns($course, $lesson->course_id);
        $lesson->update($this->lessonData($request));

        return back()->with('status', __('Kaydedildi.'));
    }

    public function destroyLesson(Course $course, Lesson $lesson)
    {
        $this->owns($course, $lesson->course_id);
        foreach ($lesson->attachments as $a) {
            Storage::disk('local')->delete($a->path);
        }
        $lesson->delete();

        return back()->with('status', __('Ders silindi.'));
    }

    /** Dersi bölüm içinde bir yukarı/aşağı taşır (sort_order takası). */
    public function moveLesson(Request $request, Course $course, Lesson $lesson)
    {
        $this->owns($course, $lesson->course_id);
        $dir = $request->input('yon') === 'yukari' ? -1 : 1;

        $siblings = Lesson::where('section_id', $lesson->section_id)->orderBy('sort_order')->orderBy('id')->get();
        $this->swap($siblings, $lesson->id, $dir);

        return back();
    }

    public function moveSection(Request $request, Course $course, CourseSection $section)
    {
        $this->owns($course, $section->course_id);
        $dir = $request->input('yon') === 'yukari' ? -1 : 1;

        $this->swap($course->sections()->orderBy('sort_order')->orderBy('id')->get(), $section->id, $dir);

        return back();
    }

    public function storeAttachment(Request $request, Course $course, Lesson $lesson)
    {
        $this->owns($course, $lesson->course_id);
        $request->validate(['file' => ['required', 'file', 'mimes:pdf,zip,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png', 'max:20480'], 'title' => ['nullable', 'string', 'max:200']], [], ['file' => 'dosya']);

        $file = $request->file('file');
        $path = $file->store('lessons/'.$lesson->id); // storage/app/private: herkese açık değil
        $lesson->attachments()->create(['title' => $request->input('title') ?: $file->getClientOriginalName(), 'path' => $path, 'size' => $file->getSize()]);

        return back()->with('status', __('Dosya yüklendi.'));
    }

    public function destroyAttachment(Course $course, LessonAttachment $attachment)
    {
        $this->authorize('update', $course);
        abort_unless($attachment->lesson->course_id === $course->id, 404);

        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();

        return back()->with('status', __('Dosya silindi.'));
    }

    /** Ders eki indirme: yönetim rolü veya kursa erişimi olan öğrenci. */
    public function download(Request $request, LessonAttachment $attachment)
    {
        $course = $attachment->lesson->course;
        $user = $request->user();
        abort_unless($user->hasAnyRole(['yonetici', 'egitmen', 'asistan']) || app(\App\Services\Learning\CourseAccess::class)->canAccess($user, $course), 403);

        return Storage::disk('local')->download($attachment->path, $attachment->title.'.'.pathinfo($attachment->path, PATHINFO_EXTENSION));
    }

    private function lessonData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(LessonType::class)],
            'video_provider' => ['nullable', Rule::enum(VideoProviderType::class)],
            'video_ref' => ['nullable', 'string', 'max:200'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'content' => ['nullable', 'string', 'max:100000'],
        ], [], ['title' => 'ders adı', 'video_ref' => 'video kimliği']);

        return [
            'title' => $data['title'],
            'type' => $data['type'],
            'video_provider' => $data['video_provider'] ?? null,
            'video_ref' => $data['video_ref'] ?? null,
            'duration_seconds' => ((int) ($data['duration_minutes'] ?? 0)) * 60,
            'content' => Html::clean($data['content'] ?? null),
            'is_preview' => $request->boolean('is_preview'),
        ];
    }

    private function owns(Course $course, int $courseId): void
    {
        $this->authorize('update', $course);
        abort_unless($course->id === $courseId, 404);
    }

    /** @param \Illuminate\Support\Collection<int, \Illuminate\Database\Eloquent\Model> $items */
    private function swap($items, int $id, int $dir): void
    {
        $ids = $items->pluck('id')->values();
        $i = $ids->search($id);
        $j = $i + $dir;
        if ($i === false || ! isset($ids[$j])) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];

        $model = $items->first();
        foreach ($ids as $order => $itemId) {
            $model::whereKey($itemId)->update(['sort_order' => $order + 1]);
        }
    }
}
