<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeBlock;
use Illuminate\Http\Request;

class HomeBlockController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.home-blocks', ['blocks' => HomeBlock::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function update(Request $request, HomeBlock $block)
    {
        $this->adminOnly($request);
        $data = $request->validate(['title' => ['nullable', 'string', 'max:200'], 'settings' => ['nullable', 'string', 'max:5000']], [], ['settings' => 'ayarlar']);

        $settings = $block->settings ?? [];
        if (filled($data['settings'] ?? null)) {
            $decoded = json_decode($data['settings'], true);
            if (! is_array($decoded)) {
                return back()->withErrors(['settings' => __('Ayarlar geçerli JSON olmalı.')]);
            }
            $settings = $decoded;
        }

        $block->update(['title' => $data['title'] ?? null, 'settings' => $settings, 'is_active' => $request->boolean('is_active')]);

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

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
