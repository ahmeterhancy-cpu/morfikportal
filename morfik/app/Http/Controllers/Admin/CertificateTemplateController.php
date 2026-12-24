<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Certificates\DeleteCertificateTemplate;
use App\Actions\Certificates\DuplicateCertificateTemplate;
use App\Actions\Certificates\SaveCertificateTemplate;
use App\Actions\Certificates\SetDefaultCertificateTemplate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CertificateTemplateRequest;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Services\Learning\CertificatePdf;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/** Yönetim › Sertifika şablonları (yalnız yönetici; modül: certificates). */
class CertificateTemplateController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', CertificateTemplate::class);

        return view('admin.certificate-templates.index', [
            'templates' => CertificateTemplate::withCount(['courses', 'certificates'])->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', CertificateTemplate::class);

        return view('admin.certificate-templates.form', $this->formData(new CertificateTemplate(CertificateTemplate::defaults())));
    }

    public function store(CertificateTemplateRequest $request, SaveCertificateTemplate $save)
    {
        Gate::authorize('create', CertificateTemplate::class);
        $template = $save->handle(new CertificateTemplate, $request->validated(), $this->files($request));

        return redirect()->route('admin.certificate-templates.edit', $template)->with('status', __('Şablon oluşturuldu.'));
    }

    public function edit(CertificateTemplate $template)
    {
        Gate::authorize('update', $template);

        return view('admin.certificate-templates.form', $this->formData($template));
    }

    public function update(CertificateTemplateRequest $request, CertificateTemplate $template, SaveCertificateTemplate $save)
    {
        Gate::authorize('update', $template);
        $save->handle($template, $request->validated(), $this->files($request));

        return back()->with('status', __('Şablon kaydedildi.'));
    }

    public function destroy(CertificateTemplate $template, DeleteCertificateTemplate $delete)
    {
        Gate::authorize('delete', $template);
        $delete->handle($template);

        return redirect()->route('admin.certificate-templates.index')->with('status', __('Şablon silindi.'));
    }

    public function duplicate(CertificateTemplate $template, DuplicateCertificateTemplate $duplicate)
    {
        Gate::authorize('create', CertificateTemplate::class);
        $copy = $duplicate->handle($template);

        return redirect()->route('admin.certificate-templates.edit', $copy)->with('status', __('Şablon kopyalandı.'));
    }

    public function makeDefault(CertificateTemplate $template, SetDefaultCertificateTemplate $action)
    {
        Gate::authorize('update', $template);
        $action->handle($template);

        return back()->with('status', __(':name artık varsayılan şablon.', ['name' => $template->name]));
    }

    /** Kayıtlı şablonun örnek veriyle PDF önizlemesi (?kurs=ID gerçek kursun adı/süresi/eğitmeni). */
    public function preview(Request $request, CertificateTemplate $template, CertificatePdf $pdf)
    {
        Gate::authorize('update', $template);
        $course = $request->integer('kurs') ? Course::find($request->integer('kurs')) : $this->sampleCourse($template);

        return $this->pdfResponse($pdf->render($template, $pdf->sampleData($course)));
    }

    /** Formdaki kaydedilmemiş değerlerle önizleme (yeni sekmede açılır, hiçbir şey kaydedilmez). */
    public function previewDraft(CertificateTemplateRequest $request, CertificatePdf $pdf)
    {
        $base = $request->integer('sablon') ? CertificateTemplate::findOrFail($request->integer('sablon')) : null;
        Gate::authorize($base ? 'update' : 'create', $base ?? CertificateTemplate::class);

        $data = $request->validated();
        $draft = $base ? $base->replicate() : new CertificateTemplate;
        $draft->fill(SaveCertificateTemplate::attributes($data));

        $images = [];
        foreach (SaveCertificateTemplate::IMAGES as $column => [$input, $remove]) {
            $file = $request->file($input);
            if ($file instanceof UploadedFile) {
                $images[$column] = 'data:'.($file->extension() === 'png' ? 'image/png' : 'image/jpeg').';base64,'.base64_encode($file->get());
            } elseif (! empty($data[$remove])) {
                $images[$column] = null;
            }
        }

        $course = ! empty($data['preview_course_id']) ? Course::find($data['preview_course_id']) : null;

        return $this->pdfResponse($pdf->render($draft, $pdf->sampleData($course), $images));
    }

    private function formData(CertificateTemplate $template): array
    {
        return [
            'template' => $template,
            'courses' => Course::orderBy('title')->pluck('title', 'id')->all(),
            'previewCourseId' => $template->exists ? $this->sampleCourse($template)?->id : null,
        ];
    }

    /** Önizleme için bu şablonu kullanan (yoksa herhangi bir) gerçek kurs */
    private function sampleCourse(CertificateTemplate $template): ?Course
    {
        return Course::where('certificate_template_id', $template->id)->latest('id')->first()
            ?? ($template->is_default ? Course::where('certificate_enabled', true)->latest('id')->first() : null);
    }

    private function files(Request $request): array
    {
        return array_filter([
            'background' => $request->file('background'),
            'signer1_signature' => $request->file('signer1_signature'),
            'signer2_signature' => $request->file('signer2_signature'),
        ]);
    }

    private function pdfResponse(string $binary)
    {
        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="sertifika-onizleme.pdf"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
