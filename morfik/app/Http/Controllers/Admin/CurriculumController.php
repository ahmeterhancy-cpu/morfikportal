<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CurriculumOrderRequest;
use App\Http\Requests\Admin\LessonRequest;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CurriculumController extends Controller
{
    public function show(Course $course)
    {
        $this->authorize('update', $course);
        abort_unless($course->type->value === 'online', 404);

        $course->load(['sections' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'), 'sections.lessons.attachments']);
        $orphans = $course->lessons()->with('attachments')->where(fn ($q) => $q->whereNull('section_id')->orWhereNotIn('section_id', $course->sections->pluck('id')))->orderBy('sort_order')->get();

        return view('admin.courses.curriculum', ['course' => $course, 'orphans' => $orphans]);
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
        $section->update($request->validate(['title' => ['required', 'string', 'max:200']], [], ['title' => 'bölüm adı']));

        return $request->wantsJson() ? response()->json(['ok' => true, 'title' => $section->title]) : back()->with('status', __('Kaydedildi.'));
    }

    public function destroySection(Course $course, CourseSection $section)
    {
        $this->owns($course, $section->course_id);
        $section->lessons()->delete();
        $section->delete();

        return back()->with('status', __('Bölüm silindi.'));
    }

    public function storeLesson(LessonRequest $request, Course $course, CourseSection $section)
    {
        $this->owns($course, $section->course_id);

        $lesson = $course->lessons()->create(['section_id' => $section->id] + $request->lessonData() + [
            'sort_order' => (int) $course->lessons()->max('sort_order') + 1,
        ]);

        return back()->with('status', __('Ders eklendi: :t', ['t' => $lesson->title]));
    }

    public function updateLesson(LessonRequest $request, Course $course, Lesson $lesson)
    {
        $this->owns($course, $lesson->course_id);
        $this->saveLesson($lesson, $request->lessonData());

        return back()->with('status', __('Kaydedildi.'));
    }

    /** Satır içi hızlı düzenleme (JSON): yalnız gönderilen alanlar. */
    public function quickLesson(LessonRequest $request, Course $course, Lesson $lesson)
    {
        $this->owns($course, $lesson->course_id);
        $this->saveLesson($lesson, $request->lessonData());

        return response()->json(['ok' => true, 'title' => $lesson->title, 'duration' => $lesson->durationLabel(), 'is_preview' => $lesson->is_preview, 'drip_days' => $lesson->drip_days]);
    }

    /**
     * Sürükle-bırak sonrası tam sıra. Bölümler ve dersler bu kursa ait olmalı;
     * ders başka bölüme taşınabilir. sort_order kurs genelinde ardışık yazılır.
     */
    public function reorder(CurriculumOrderRequest $request, Course $course)
    {
        $this->authorize('update', $course);
        $sections = collect($request->validated('sections'));
        $sectionIds = $sections->pluck('id')->map(fn ($id) => (int) $id);
        $lessonIds = $sections->flatMap(fn ($s) => $s['lessons'])->map(fn ($id) => (int) $id);

        abort_if($lessonIds->duplicates()->isNotEmpty(), 422);
        abort_unless($course->sections()->whereIn('id', $sectionIds)->count() === $sectionIds->count(), 404);
        abort_unless($course->lessons()->whereIn('id', $lessonIds)->count() === $lessonIds->count(), 404);

        DB::transaction(function () use ($sections) {
            $n = 0;
            foreach ($sections->values() as $i => $s) {
                CourseSection::whereKey($s['id'])->update(['sort_order' => $i + 1]);
                foreach ($s['lessons'] as $lessonId) {
                    Lesson::whereKey($lessonId)->update(['section_id' => $s['id'], 'sort_order' => ++$n]);
                }
            }
        });

        return response()->json(['ok' => true]);
    }

    /** Bölüm değişirse ders yeni bölümün sonuna gider. */
    private function saveLesson(Lesson $lesson, array $data): void
    {
        if (array_key_exists('section_id', $data) && $data['section_id'] !== null && (int) $data['section_id'] !== $lesson->section_id) {
            $data['sort_order'] = (int) Lesson::where('section_id', $data['section_id'])->max('sort_order') + 1;
        } elseif (array_key_exists('section_id', $data) && $data['section_id'] === null) {
            unset($data['section_id']); // bölümsüz bırakma yok
        }
        $lesson->update($data);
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
