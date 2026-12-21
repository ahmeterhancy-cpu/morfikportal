<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentSource;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $students = $this->query($request)->withCount(['orders', 'enrollments'])->latest('id')->paginate(25)->withQueryString();

        return view('admin.students.index', ['students' => $students, 'q' => $request->query('q')]);
    }

    public function show(Request $request, User $student)
    {
        $this->adminOnly($request);

        return view('admin.students.show', [
            'student' => $student->load(['orders.items', 'enrollments.course', 'tickets.session.course', 'consultingCredits.package', 'subscriptions.plan', 'certificates.course']),
            'courses' => Course::where('type', 'online')->orderBy('title')->pluck('title', 'id')->all(),
        ]);
    }

    /** Elle kurs erişimi ver. */
    public function grant(Request $request, User $student)
    {
        $this->adminOnly($request);
        $data = $request->validate(['course_id' => ['required', 'exists:courses,id']]);

        Enrollment::updateOrCreate(
            ['user_id' => $student->id, 'course_id' => $data['course_id'], 'source' => EnrollmentSource::Manual],
            ['status' => 'active', 'starts_at' => now(), 'ends_at' => null]
        );

        return back()->with('status', __('Erişim verildi.'));
    }

    public function revoke(Request $request, User $student, Enrollment $enrollment)
    {
        $this->adminOnly($request);
        abort_unless($enrollment->user_id === $student->id, 404);
        $enrollment->update(['status' => 'revoked']);

        return back()->with('status', __('Erişim kaldırıldı.'));
    }

    public function export(Request $request)
    {
        $this->adminOnly($request);
        $rows = $this->query($request)->withCount('orders')->orderBy('id')->get();

        return response()->streamDownload(function () use ($rows) {
            $w = new CsvWriter;
            $w->openToFile('php://output');
            $w->addRow(Row::fromValues(['Ad soyad', 'E-posta', 'Telefon', 'Kayıt tarihi', 'Sipariş sayısı']));
            foreach ($rows as $u) {
                $w->addRow(Row::fromValues([$u->name, $u->email, $u->phone, $u->created_at->format('d.m.Y'), $u->orders_count]));
            }
            $w->close();
        }, 'ogrenciler.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request)
    {
        return User::role('ogrenci')->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
