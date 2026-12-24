<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseType;
use App\Enums\EventSessionStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\EventSessionDay;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Yönetim › Oturumlar: tüm etkinliklerin oturumları, süzgeç, doluluk, katılım oranı, yoklamaya hızlı geçiş. */
class SessionListController extends Controller
{
    public const FILTERS = ['bugun', 'yaklasan', 'gecmis', 'iptal', 'tumu'];

    public function index(Request $request)
    {
        $user = $request->user();
        $this->authorize('viewAny', Course::class);
        $own = $user->hasAnyRole(['yonetici', 'asistan']) ? null : $user->id; // eğitmen yalnız kendi etkinlikleri

        $filter = in_array($request->query('durum'), self::FILTERS, true) ? $request->query('durum') : 'yaklasan';
        $courseId = $request->integer('etkinlik') ?: null;
        $instructorId = $own ? null : ($request->integer('egitmen') ?: null);
        $search = trim((string) $request->query('q'));

        $base = fn (): Builder => CourseSession::query()
            ->whereHas('course', fn ($c) => $c->whereIn('type', \App\Enums\CourseType::sessionValues())
                ->when($own, fn ($q) => $q->forInstructor($own))
                ->when($instructorId, fn ($q) => $q->forInstructor($instructorId))
                ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.$search.'%')))
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId));

        $sessions = $base()
            ->with(['course.instructors', 'days'])
            ->withCount([
                'tickets as sold_count' => fn ($q) => $q->where('status', '!=', TicketStatus::Cancelled->value),
                'days as past_days_count' => fn ($q) => $q->where('starts_at', '<=', now()),
                'attendances as attended_count',
            ])
            ->tap(fn ($q) => $this->applyFilter($q, $filter))
            ->paginate(25)->withQueryString();

        $scope = fn ($q) => $q->whereHas('course', fn ($c) => $c->whereIn('type', \App\Enums\CourseType::sessionValues())->when($own, fn ($x) => $x->forInstructor($own)));
        $todayDays = EventSessionDay::whereDate('starts_at', today())->whereHas('session', fn ($s) => $scope($s)->where('status', '!=', EventSessionStatus::Cancelled->value))->count();
        $upcoming = CourseSession::where('ends_at', '>=', now())->where('status', '!=', EventSessionStatus::Cancelled->value)->tap($scope);
        $pastIds = CourseSession::where('status', '!=', EventSessionStatus::Cancelled->value)->where('starts_at', '>=', now()->subDays(90))->where('starts_at', '<=', now())->tap($scope)->pluck('id');

        return view('admin.sessions.index', [
            'sessions' => $sessions, 'filter' => $filter, 'courseId' => $courseId, 'instructorId' => $instructorId, 'search' => $search, 'own' => $own,
            'courses' => Course::whereIn('type', \App\Enums\CourseType::sessionValues())->when($own, fn ($q) => $q->forInstructor($own))->orderBy('title')->pluck('title', 'id')->all(),
            'instructors' => $own ? [] : User::whereIn('id', \Illuminate\Support\Facades\DB::table('course_instructor')->whereIn('course_id', Course::whereIn('type', \App\Enums\CourseType::sessionValues())->select('id'))->select('user_id'))->orderBy('name')->pluck('name', 'id')->all(),
            'stats' => [
                'today' => $todayDays,
                'upcoming' => (clone $upcoming)->count(),
                'tickets' => Ticket::whereIn('course_session_id', (clone $upcoming)->select('id'))->where('status', '!=', TicketStatus::Cancelled->value)->count(),
                'rate' => $this->rate($pastIds->all()),
            ],
        ]);
    }

    /** Katılım oranı (%): başlamış günlerdeki yoklama / (aktif bilet × başlamış gün). */
    public static function rateFor(int $attended, int $tickets, int $pastDays): ?int
    {
        return $tickets > 0 && $pastDays > 0 ? (int) min(100, round($attended * 100 / ($tickets * $pastDays))) : null;
    }

    private function rate(array $sessionIds): ?int
    {
        if ($sessionIds === []) {
            return null;
        }
        $slots = 0;
        foreach (CourseSession::whereIn('id', $sessionIds)->withCount(['tickets as active_count' => fn ($q) => $q->where('status', '!=', TicketStatus::Cancelled->value), 'days as past_days_count' => fn ($q) => $q->where('starts_at', '<=', now())])->get() as $s) {
            $slots += $s->active_count * $s->past_days_count;
        }
        $attended = Attendance::whereHas('day', fn ($d) => $d->whereIn('course_session_id', $sessionIds)->where('starts_at', '<=', now()))->count();

        return $slots > 0 ? (int) min(100, round($attended * 100 / $slots)) : null;
    }

    private function applyFilter(Builder $q, string $filter): void
    {
        $active = fn ($x) => $x->where('status', '!=', EventSessionStatus::Cancelled->value);
        match ($filter) {
            'bugun' => $active($q)->whereHas('days', fn ($d) => $d->whereDate('starts_at', today()))->orderBy('starts_at'),
            'yaklasan' => $active($q)->where('ends_at', '>=', now())->orderBy('starts_at'),
            'gecmis' => $active($q)->where('ends_at', '<', now())->orderByDesc('starts_at'),
            'iptal' => $q->where('status', EventSessionStatus::Cancelled->value)->orderByDesc('starts_at'),
            default => $q->orderByDesc('starts_at'),
        };
    }
}
