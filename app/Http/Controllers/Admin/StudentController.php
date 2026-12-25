<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Enrollments\GrantCourseAccess;
use App\Enums\CourseType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudentGrantRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Learning\CourseProgress;
use App\Services\Community\StudentQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;

/** Öğrenciler (yalnız yönetici): süzgeçli liste, detay, elle erişim, not, doğrulama, parola bağlantısı, CSV. */
class StudentController extends Controller
{
    public function __construct(private StudentQuery $students) {}

    public function index(Request $request)
    {
        $this->adminOnly($request);
        $filters = $this->students->filters($request);

        $list = $this->students->build($filters)
            ->withCount(['enrollments' => fn ($e) => $e->where('status', 'active'), 'orders' => fn ($o) => $o->where('status', OrderStatus::Paid->value)])
            ->withSum(['orders as spent' => fn ($o) => $o->where('status', OrderStatus::Paid->value)], 'total')
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.students.index', [
            'students' => $list,
            'filters' => $filters,
            'tabs' => $this->students->tabs(),
            'counts' => $this->students->counts(),
            'courses' => Course::orderBy('title')->pluck('title', 'id')->all(),
        ]);
    }

    public function show(Request $request, User $student, CourseProgress $progress)
    {
        $this->adminOnly($request);
        $student->load([
            'roles',
            'orders' => fn ($q) => $q->with('items')->latest('id'),
            'enrollments' => fn ($q) => $q->with('course')->latest('id'),
            'tickets' => fn ($q) => $q->with('session.course')->latest('id'),
            'appointments' => fn ($q) => $q->with(['credit.package', 'credit.course', 'instructor'])->latest('starts_at')->limit(20),
            'consultingCredits.package', 'consultingCredits.course',
            'subscriptions' => fn ($q) => $q->with('plan')->latest('ends_at'),
            'certificates.course',
            'consents' => fn ($q) => $q->latest('id')->limit(20),
            'questions' => fn ($q) => $q->with('course')->withCount('answers')->latest()->limit(10),
            'reviews' => fn ($q) => $q->with('course')->latest()->limit(10),
        ]);

        $progressMap = $student->enrollments
            ->filter(fn ($e) => $e->course && $e->course->type->hasCurriculum())
            ->mapWithKeys(fn ($e) => [$e->id => $progress->summary($student, $e->course)]);

        return view('admin.students.show', [
            'student' => $student,
            'progress' => $progressMap,
            'spent' => (int) $student->orders->where('status', OrderStatus::Paid)->sum('total'),
            'courses' => Course::whereIn('type', CourseType::curriculumValues())
                ->whereNotIn('id', $student->enrollments->where('status.value', 'active')->pluck('course_id'))
                ->orderBy('title')->pluck('title', 'id')->all(),
        ]);
    }

    /** Elle kurs erişimi ver; bitiş tarihi boşsa süresiz. */
    public function grant(StudentGrantRequest $request, User $student, GrantCourseAccess $grant)
    {
        $data = $request->validated();
        $enrollment = $grant->handle($student, (int) $data['course_id']);
        if (! empty($data['ends_at'])) {
            $enrollment->update(['ends_at' => \Illuminate\Support\Carbon::parse($data['ends_at'])->endOfDay()]);
        }

        return back()->with('status', __('Erişim verildi.'));
    }

    public function revoke(Request $request, User $student, Enrollment $enrollment)
    {
        $this->adminOnly($request);
        abort_unless($enrollment->user_id === $student->id, 404);
        $enrollment->update(['status' => 'revoked']);
        if ($enrollment->order_item_id === null) {
            app(\App\Services\Booking\CourseMeetingCredits::class)->revokeUnordered($student->id, $enrollment->course_id);
        }

        return back()->with('status', __('Erişim kaldırıldı. İlerleme kaydı korunur.'));
    }

    public function note(Request $request, User $student)
    {
        $this->adminOnly($request);
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:5000']], [], ['admin_note' => 'not']);
        $student->forceFill(['admin_note' => $data['admin_note'] ?: null])->save();

        return back()->with('status', __('Not kaydedildi.'));
    }

    public function verify(Request $request, User $student)
    {
        $this->adminOnly($request);
        if (! $student->hasVerifiedEmail()) {
            $student->forceFill(['email_verified_at' => now(), 'email_verification_code' => null])->save();
        }

        return back()->with('status', __('E-posta doğrulandı olarak işaretlendi.'));
    }

    public function resetLink(Request $request, User $student)
    {
        $this->adminOnly($request);
        try {
            $status = Password::sendResetLink(['email' => $student->email]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['reset' => __('E-posta kuyruğa alınamadı.')]);
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __('Parola sıfırlama bağlantısı :email adresine gönderilecek.', ['email' => $student->email]))
            : back()->withErrors(['reset' => __('Bağlantı az önce gönderildi; biraz sonra tekrar deneyin.')]);
    }

    public function export(Request $request)
    {
        $this->adminOnly($request);
        $rows = $this->students->build($this->students->filters($request))
            ->withCount(['enrollments' => fn ($e) => $e->where('status', 'active'), 'orders' => fn ($o) => $o->where('status', OrderStatus::Paid->value)])
            ->withSum(['orders as spent' => fn ($o) => $o->where('status', OrderStatus::Paid->value)], 'total')
            ->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $w = new CsvWriter;
            $w->openToFile('php://output');
            $w->addRow(Row::fromValues(['Ad soyad', 'E-posta', 'Telefon', 'E-posta doğrulandı', 'Kayıt tarihi', 'Son giriş', 'Aktif eğitim', 'Ödenen sipariş', 'Toplam harcama (TL)']));
            foreach ($rows as $u) {
                $w->addRow(Row::fromValues([
                    $u->name, $u->email, (string) $u->phone, $u->hasVerifiedEmail() ? 'Evet' : 'Hayır',
                    $u->created_at->format('d.m.Y'), $u->last_login_at?->format('d.m.Y H:i') ?? '',
                    $u->enrollments_count, $u->orders_count, number_format(((int) $u->spent) / 100, 2, ',', ''),
                ]));
            }
            $w->close();
        }, 'ogrenciler-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
