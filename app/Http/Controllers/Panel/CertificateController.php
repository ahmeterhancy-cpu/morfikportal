<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\Learning\CertificatePdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CertificateController extends Controller
{
    public function index(Request $request)
    {
        return view('panel.certificates', ['certificates' => $request->user()->certificates()->with('course')->latest('issued_at')->get()]);
    }

    public function download(Request $request, Certificate $certificate, CertificatePdf $pdf)
    {
        abort_unless($certificate->user_id === $request->user()->id, 404);

        return Storage::disk('local')->download($pdf->path($certificate), 'sertifika-'.$certificate->number.'.pdf');
    }
}
