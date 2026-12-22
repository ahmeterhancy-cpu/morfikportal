<?php

namespace App\Actions\Earnings;

use App\Models\Course;
use App\Models\Earning;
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

    /** @return array<int,int> eğitmen kullanıcı id => tamamlanan ders sayısı */
    private function weights(): array
    {
        return DB::table('lesson_progress')
            ->join('lessons', 'lessons.id', '=', 'lesson_progress.lesson_id')
            ->join('courses', 'courses.id', '=', 'lessons.course_id')
            ->where('courses.in_subscription', true)->whereNotNull('courses.instructor_id')->whereNull('courses.deleted_at')
            ->where('lesson_progress.completed_at', '>=', now()->subDays(30))
            ->groupBy('courses.instructor_id')->orderBy('courses.instructor_id')
            ->selectRaw('courses.instructor_id as instructor_id, count(*) as n')->pluck('n', 'instructor_id')->map(fn ($n) => (int) $n)->all();
    }
}
