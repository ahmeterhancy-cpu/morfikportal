<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Certificates\IssueCertificate;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use App\Services\Learning\CertificatePdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CertificateController extends Controller
{
    public function index(Request $request)
    {
        $this->allowed($request);

        return view('admin.certificates.index', [
            'certificates' => Certificate::with(['user', 'course', 'template'])->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('number', 'like', "%{$t}%")->orWhere('verification_code', 'like', "%{$t}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%"))))->latest('issued_at')->paginate(25)->withQueryString(),
            'courses' => Course::orderBy('title')->pluck('title', 'id')->all(), 'q' => $request->query('q'),
        ]);
    }

    /** Elle sertifika ver (kullanıcı e-postası + kurs). */
    public function store(Request $request, IssueCertificate $issue)
    {
        $this->allowed($request);
        $data = $request->validate(['email' => ['required', 'email'], 'course_id' => ['required', 'exists:courses,id']]);
        $user = User::where('email', strtolower($data['email']))->first();
        if (! $user) {
            return back()->withErrors(['email' => __('Bu e-postayla kayıtlı kullanıcı yok.')])->withInput();
        }

        $issue->handle($user, Course::findOrFail($data['course_id']), force: true);

        return back()->with('status', __('Sertifika verildi.'));
    }

    public function download(Request $request, Certificate $certificate, CertificatePdf $pdf)
    {
        $this->allowed($request);

        return Storage::disk('local')->download($pdf->path($certificate), 'sertifika-'.$certificate->number.'.pdf');
    }

    /** Saklı PDF'i silip kursun güncel şablonuyla yeniden üretir (yalnız yönetici). */
    public function regenerate(Request $request, Certificate $certificate, CertificatePdf $pdf)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $pdf->regenerate($certificate);

        return back()->with('status', __('Sertifika PDF\'i yeniden oluşturuldu.'));
    }

    public function destroy(Request $request, Certificate $certificate)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        if ($certificate->pdf_path) {
            Storage::disk('local')->delete($certificate->pdf_path);
        }
        $certificate->delete();

        return back()->with('status', __('Sertifika iptal edildi.'));
    }

    private function allowed(Request $request): void
    {
        abort_unless($request->user()->hasAnyRole(['yonetici', 'egitmen']), 403);
    }
}
