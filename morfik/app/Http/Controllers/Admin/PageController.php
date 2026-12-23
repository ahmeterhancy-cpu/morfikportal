<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Html;
use Illuminate\Http\Request;

/** Sayfalar ve yasal metinler. Yasal metin, taslak yer tutucu içerikle yayımlanamaz (kayıt/ödeme kilidi bu yüzden güvenli). */
class PageController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.pages.index', ['pages' => Page::orderBy('kind')->orderBy('title')->get()]);
    }

    public function edit(Request $request, Page $page)
    {
        $this->adminOnly($request);

        return view('admin.pages.edit', ['page' => $page]);
    }

    public function update(Request $request, Page $page)
    {
        $this->adminOnly($request);
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'body' => ['nullable', 'string', 'max:300000'], 'status' => ['required', 'in:draft,published']], [], ['title' => 'başlık', 'body' => 'içerik']);
        $body = Html::clean($data['body'] ?? null);

        if ($data['status'] === 'published') {
            if (blank(strip_tags((string) $body))) {
                return back()->withErrors(['body' => __('Boş içerik yayımlanamaz.')])->withInput();
            }
            if ($page->kind === 'legal' && preg_match('/\[[^\]]*(hazırlanacak|Taslak|taslak)[^\]]*\]/u', (string) $body)) {
                return back()->withErrors(['body' => __('Yer tutucu ([… hazırlanacak]) içeren yasal metin yayımlanamaz. Gerçek metni girin.')])->withInput();
            }
        }

        $changed = $body !== $page->body;
        $page->fill(['title' => $data['title'], 'body' => $body, 'status' => $data['status']]);
        if ($page->kind === 'legal' && $changed && $page->status === PageStatus::Published) {
            $page->version++; // yayımlanan yasal metin değişince sürüm artar (onay kayıtlarıyla eşleşir)
        }
        if ($data['status'] === 'published' && ! $page->published_at) {
            $page->published_at = now();
        }
        $page->save();

        return back()->with('status', __('Kaydedildi.'));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
