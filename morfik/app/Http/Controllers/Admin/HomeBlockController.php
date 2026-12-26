<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\HomeBlockRequest;
use App\Models\Announcement;
use App\Models\HomeBlock;
use App\Services\Content\HeroSlides;
use Illuminate\Http\Request;

/** Yönetim › Ana Sayfa & Duyurular: blok sırası/görünürlüğü, blok ayarları, hero slaytları. */
class HomeBlockController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $blocks = HomeBlock::orderBy('sort_order')->orderBy('id')->get();
        $block = $blocks->firstWhere('id', (int) $request->query('blok')) ?? $blocks->first();

        return view('admin.home-blocks', [
            'blocks' => $blocks,
            'block' => $block,
            'slides' => $block?->type === 'hero' ? HeroSlides::all($block) : [],
            'announcementCount' => Announcement::current()->count(),
        ]);
    }

    public function update(HomeBlockRequest $request, HomeBlock $block)
    {
        $settings = $request->blockSettings($block);
        if ($settings === null) {
            return back()->withErrors(['settings' => __('Ayarlar geçerli JSON olmalı.')])->withInput();
        }

        $block->update(['title' => $request->validated('title'), 'settings' => $settings, 'is_active' => $request->boolean('is_active')]);

        return back()->with('status', __('Kaydedildi.'));
    }

    public function move(Request $request, HomeBlock $block)
    {
        $this->adminOnly($request);
        $ids = HomeBlock::orderBy('sort_order')->orderBy('id')->pluck('id')->values();
        $i = $ids->search($block->id);
        $j = $i + ($request->input('yon') === 'yukari' ? -1 : 1);
        if (isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $order => $id) {
                HomeBlock::whereKey($id)->update(['sort_order' => $order]);
            }
        }

        return back();
    }

    /** Blok türlerinin yönetimdeki adı */
    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'hero' => __('Slayt gösterisi'), 'features' => __('Avantajlar'), 'categories' => __('Kategoriler'),
            'featured_courses' => __('Öne çıkan eğitimler'), 'upcoming_events' => __('Yaklaşan etkinlikler'),
            'instructors' => __('Eğitmenler'), 'steps' => __('Nasıl çalışır'), 'consulting' => __('Danışmanlık tanıtımı'),
            'plans' => __('Üyelik planları'), 'reviews' => __('Öğrenci yorumları'), 'books' => __('Mağaza ürünleri'),
            'faq' => __('Sık sorulan sorular'), 'newsletter' => __('Bülten'), 'posts' => __('Blog yazıları'),
            default => $type,
        };
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
