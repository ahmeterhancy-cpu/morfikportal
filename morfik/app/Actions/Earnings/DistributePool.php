<?php

namespace App\Actions\Earnings;

use App\Models\Course;
use App\Models\Earning;
use App\Support\InstructorSplit;
use Illuminate\Support\Facades\DB;

/**
 * Abonelik havuzunu eğitmenlere böler. Ağırlık: son 30 günde, abonelik kapsamındaki kurslarda tamamlanan ders sayısı.
 * Tamamlanan ders yoksa havuz bekler (sonraki çalıştırmada dağıtılır). İade süresi dolmamış havuz payı dağıtılmaz.
 */
class DistributePool
{
    /** @return int dağıtılan havuz satırı sayısı */
    public function handle(): int
    {
        $pools = Earning::where('party', 'pool')->where('status', 'open')->where('available_at', '<=', now())->orderBy('id')->get();
        if ($pools->isEmpty()) {
            return 0;
        }

        $weights = $this->weights();
        $total = array_sum($weights);
        if ($total === 0) {
            return 0;
        }

        $done = 0;
        DB::transaction(function () use ($pools, $weights, $total, &$done) {
            foreach ($pools as $pool) {
                $given = 0;
                $ids = array_keys($weights);
                foreach ($ids as $n => $instructorId) {
                    $share = $n === array_key_last($ids) ? $pool->amount - $given : (int) floor($pool->amount * $weights[$instructorId] / $total);
                    $given += $share;
                    if ($share <= 0) {
                        continue;
                    }
                    Earning::create([
                        'order_item_id' => $pool->order_item_id, 'parent_id' => $pool->id, 'party' => 'instructor', 'user_id' => $instructorId,
                        'kind' => 'subscription', 'base_amount' => $pool->amount, 'pct' => 0, 'amount' => $share, 'status' => 'open', 'available_at' => now(),
                    ]);
                }
                $pool->update(['status' => 'distributed']);
                $done++;
            }
        });

        return $done;
    }

    /**
     * Kurs başına tamamlanan ders sayısı, kursun eğitmenlerine pay yüzdesiyle (boşsa eşit) bölünür.
     * Ölçek InstructorSplit::SCALE; tek eğitmenli kurslarda oranlar eskisiyle aynıdır.
     *
     * @return array<int,int> eğitmen kullanıcı id => ağırlık
     */
    private function weights(): array
    {
        $perCourse = DB::table('lesson_progress')
            ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->join('courses', 'courses.id', '=', 'lessons.course_id')
            ->where('courses.in_subscription', true)->whereNotNull('courses.instructor_id')->whereNull('courses.deleted_at')
            ->where('lesson_progress.completed_at', '>=', now()->subDays(30))
            ->groupBy('courses.id')->selectRaw('courses.id as course_id, count(*) as n')->pluck('n', 'course_id');
        if ($perCourse->isEmpty()) {
            return [];
        }

        $members = DB::table('course_instructor')->whereIn('course_id', $perCourse->keys())->orderBy('sort_order')->orderBy('id')->get(['course_id', 'user_id', 'share_pct'])->groupBy('course_id');
        $leads = DB::table('courses')->whereIn('id', $perCourse->keys())->pluck('instructor_id', 'id');

        $weights = [];
        foreach ($perCourse as $courseId => $n) {
            $list = ($members[$courseId] ?? collect())->map(fn ($m) => [(int) $m->user_id, $m->share_pct === null ? null : (int) $m->share_pct])->all()
                ?: [[(int) $leads[$courseId], null]];
            foreach (InstructorSplit::weights($list) as $userId => $w) {
                $weights[$userId] = ($weights[$userId] ?? 0) + (int) $n * $w;
            }
        }
        ksort($weights);

        return $weights;
    }
}
