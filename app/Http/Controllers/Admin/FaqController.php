<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\FaqRequest;
use App\Models\Faq;
use Illuminate\Http\Request;

/** Sık sorulan sorular: kategori, sıra, yayın; "kurs sayfalarında göster" (kursun kendi SSS'si yoksa). */
class FaqController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $q = trim((string) $request->query('q', ''));
        $faqs = Faq::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.faqs', [
            'faqs' => $q === '' ? $faqs : $faqs->filter(fn ($f) => mb_stripos($f->question.' '.$f->answer, $q) !== false),
            'groups' => $faqs->pluck('category')->filter()->unique()->sort()->values(),
            'total' => $faqs->count(),
            'q' => $q,
        ]);
    }

    public function store(FaqRequest $request)
    {
        Faq::create($request->payload() + ['sort_order' => (int) Faq::max('sort_order') + 1]);

        return back()->with('status', __('Soru eklendi.'));
    }

    public function update(FaqRequest $request, Faq $faq)
    {
        $faq->update($request->payload());

        return back()->with('status', __('Soru kaydedildi.'));
    }

    /** Bir yukarı/aşağı taşır; sıra numaraları yeniden düzenlenir. */
    public function move(Request $request, Faq $faq)
    {
        $this->adminOnly($request);
        $ids = Faq::orderBy('sort_order')->orderBy('id')->pluck('id')->values();
        $i = $ids->search($faq->id);
        $j = $i + ($request->input('yon') === 'yukari' ? -1 : 1);
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $order => $id) {
                Faq::whereKey($id)->update(['sort_order' => $order + 1]);
            }
        }

        return back();
    }

    public function destroy(Request $request, Faq $faq)
    {
        $this->adminOnly($request);
        $faq->delete();

        return back()->with('status', __('Soru silindi.'));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
