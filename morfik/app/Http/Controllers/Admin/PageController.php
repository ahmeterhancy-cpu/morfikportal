<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Content\SavePage;
use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\PageRequest;
use App\Models\Consent;
use App\Models\LegalVersion;
use App\Models\Page;
use Illuminate\Http\Request;

/** Sayfalar ve yasal metinler. Yasal metin, taslak yer tutucu içerikle yayımlanamaz (kayıt/ödeme kilidi bu yüzden güvenli). */
class PageController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.pages.index', ['pages' => Page::withCount('versions')->orderBy('kind')->orderBy('title')->get()]);
    }

    public function create(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.pages.edit', ['page' => new Page(['kind' => 'page', 'status' => PageStatus::Draft, 'version' => 1]), 'versions' => collect(), 'acceptances' => []]);
    }

    public function store(PageRequest $request, SavePage $save)
    {
        $page = $save->handle(new Page, $request->validated(), $request->user());

        return redirect()->route('admin.pages.edit', $page)->with('status', __('Sayfa oluşturuldu.'));
    }

    public function edit(Request $request, Page $page)
    {
        $this->adminOnly($request);

        return view('admin.pages.edit', [
            'page' => $page,
            'versions' => $page->kind === 'legal' ? $page->versions()->with('publisher')->get() : collect(),
            'acceptances' => $page->slug === 'kvkk' ? $this->kvkkAcceptances() : [],
        ]);
    }

    public function update(PageRequest $request, Page $page, SavePage $save)
    {
        $save->handle($page, $request->validated(), $request->user());

        return back()->with('status', __('Kaydedildi.'));
    }

    /** Yalnız serbest sayfalar silinir (yasal metinler ve Hakkımızda koddan bağlıdır). */
    public function destroy(Request $request, Page $page)
    {
        $this->adminOnly($request);
        if ($page->isSystem()) {
            return back()->with('error', __('Bu sayfa silinemez; taslağa alabilirsiniz.'));
        }
        $page->delete();

        return redirect()->route('admin.pages')->with('status', __('Sayfa silindi.'));
    }

    /** Arşivdeki bir yasal metin sürümü (salt okunur). */
    public function version(Request $request, Page $page, int $version)
    {
        $this->adminOnly($request);
        $snapshot = LegalVersion::with('publisher')->where('page_id', $page->id)->where('version', $version)->firstOrFail();

        return view('admin.pages.version', ['page' => $page, 'snapshot' => $snapshot]);
    }

    /** KVKK onayları sürüme göre (kayıtta alınan onay, sürüm numarasıyla saklanır). */
    private function kvkkAcceptances(): array
    {
        return Consent::where('type', 'kvkk')->where('granted', true)->whereRaw("version not like 'order:%'")
            ->selectRaw('version, count(*) as total')->groupBy('version')->pluck('total', 'version')->all();
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
