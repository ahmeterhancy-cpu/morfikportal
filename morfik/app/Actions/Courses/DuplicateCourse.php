<?php

namespace App\Actions\Courses;

use App\Enums\CourseStatus;
use App\Models\Course;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Kursu taslak kopya olarak çoğaltır: alanlar + bölümler + dersler + sınavlar (soru ve seçenekleriyle).
 * Satış, erişim, yorum, oturum ve ders ekleri (dosyalar) kopyalanmaz.
 */
class DuplicateCourse
{
    public function handle(Course $source): Course
    {
        return DB::transaction(function () use ($source) {
            $source->loadMissing(['sections', 'lessons', 'quizzes.questions.options']);

            $title = Str::limit($source->title, 190, '').' '.__('(kopya)');
            $copy = $source->replicate(['slug', 'published_at', 'cover_path']);
            $copy->fill([
                'title' => $title,
                'slug' => Course::uniqueSlug($title),
                'status' => CourseStatus::Draft,
                'published_at' => null,
                'is_featured' => false,
                'cover_path' => $this->copyCover($source->cover_path),
            ]);
            $copy->save();

            // Eğitmenler sırası ve pay yüzdeleriyle
            DB::table('course_instructor')->where('course_id', $copy->id)->delete();
            DB::table('course_instructor')->insert(DB::table('course_instructor')->where('course_id', $source->id)->orderBy('sort_order')->get()
                ->map(fn ($r) => ['course_id' => $copy->id, 'user_id' => $r->user_id, 'share_pct' => $r->share_pct, 'sort_order' => $r->sort_order, 'created_at' => now(), 'updated_at' => now()])->all());

            $sectionMap = [];
            foreach ($source->sections as $section) {
                $new = $section->replicate();
                $new->course_id = $copy->id;
                $new->save();
                $sectionMap[$section->id] = $new->id;
            }

            $lessonMap = [];
            foreach ($source->lessons as $lesson) {
                $new = $lesson->replicate();
                $new->course_id = $copy->id;
                $new->section_id = $lesson->section_id ? ($sectionMap[$lesson->section_id] ?? null) : null;
                $new->save();
                $lessonMap[$lesson->id] = $new->id;
            }

            foreach ($source->quizzes as $quiz) {
                $new = $quiz->replicate();
                $new->course_id = $copy->id;
                foreach (['lesson_id' => $lessonMap, 'section_id' => $sectionMap] as $column => $map) {
                    if (array_key_exists($column, $quiz->getAttributes())) {
                        $new->{$column} = $quiz->{$column} ? ($map[$quiz->{$column}] ?? null) : null;
                    }
                }
                $new->save();

                foreach ($quiz->questions as $question) {
                    $q = $question->replicate();
                    $q->quiz_id = $new->id;
                    $q->save();
                    foreach ($question->options as $option) {
                        $o = $option->replicate();
                        $o->quiz_question_id = $q->id;
                        $o->save();
                    }
                }
            }

            return $copy;
        });
    }

    /** Kapak dosyası kopyalanır; aynı dosyayı iki kurs paylaşırsa birinde değiştirmek diğerini bozar. */
    private function copyCover(?string $path): ?string
    {
        if (! $path || str_starts_with($path, 'seed/')) {
            return $path;
        }
        $disk = Storage::disk('public_uploads');
        if (! $disk->exists($path)) {
            return null;
        }
        $target = dirname($path).'/'.Str::lower(Str::random(20)).'.'.pathinfo($path, PATHINFO_EXTENSION);
        $disk->copy($path, $target);

        return $target;
    }
}
