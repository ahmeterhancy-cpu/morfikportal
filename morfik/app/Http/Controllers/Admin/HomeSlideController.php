<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\SlideRequest;
use App\Services\Content\HeroSlides;
use Illuminate\Http\Request;

/** Hero slaytları: ekle, düzenle (görsel, düğme, zamanlama), sırala, sil; geçiş süresi. */
class HomeSlideController extends Controller
{
    public function store(SlideRequest $request)
    {
        $block = HeroSlides::block();
        if (count(HeroSlides::all($block)) >= HeroSlides::MAX) {
            return back()->withErrors(['title' => __('En fazla :n slayt eklenebilir.', ['n' => HeroSlides::MAX])]);
        }
        HeroSlides::add($block, $request->slideData(), $request->file('image'));

        return $this->back($block)->with('status', __('Slayt eklendi.'));
    }

    public function update(SlideRequest $request, string $slide)
    {
        $block = HeroSlides::block();
        abort_unless(HeroSlides::update($block, $slide, $request->slideData(), $request->file('image'), $request->boolean('remove_image')), 404);

        return $this->back($block)->with('status', __('Slayt kaydedildi.'));
    }

    public function move(Request $request, string $slide)
    {
        $this->adminOnly($request);
        $block = HeroSlides::block();
        HeroSlides::move($block, $slide, $request->input('yon') === 'yukari' ? -1 : 1);

        return $this->back($block);
    }

    public function destroy(Request $request, string $slide)
    {
        $this->adminOnly($request);
        $block = HeroSlides::block();
        abort_unless(HeroSlides::remove($block, $slide), 404);

        return $this->back($block)->with('status', __('Slayt silindi.'));
    }

    public function settings(Request $request)
    {
        $this->adminOnly($request);
        $v = $request->validate(['interval' => ['required', 'integer', 'min:0', 'max:30']], [], ['interval' => 'geçiş süresi']);
        $block = HeroSlides::block();
        $block->settings = array_merge((array) $block->settings, ['interval' => (int) $v['interval']]);
        $block->save();

        return $this->back($block)->with('status', __('Kaydedildi.'));
    }

    private function back($block)
    {
        return redirect()->route('admin.home-blocks', ['blok' => $block->id]);
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
