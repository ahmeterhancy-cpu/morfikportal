<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TextOverride;
use App\Services\Texts\TextIndex;
use Illuminate\Http\Request;

/** Yönetim › Site Metinleri: koddaki sabit metinleri koda dokunmadan değiştirir. */
class TextController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $q = trim((string) $request->query('q', ''));
        $area = $request->query('bolum');

        $items = collect(TextIndex::load())
            ->when($area, fn ($c) => $c->where('area', $area))
            ->when($q !== '', fn ($c) => $c->filter(fn ($i) => mb_stripos($i['key'], $q) !== false))
            ->values();
        $overrides = TextOverride::pluck('value', 'key');

        $page = max(1, (int) $request->query('sayfa', 1));

        return view('admin.texts', [
            'items' => $items->forPage($page, 40), 'total' => $items->count(), 'page' => $page, 'perPage' => 40,
            'overrides' => $overrides, 'areas' => collect(TextIndex::load())->pluck('area')->unique()->sort()->values(), 'q' => $q, 'area' => $area,
        ]);
    }

    public function update(Request $request)
    {
        $this->adminOnly($request);
        $data = $request->validate(['key' => ['required', 'string', 'max:5000'], 'value' => ['nullable', 'string', 'max:5000']]);

        // Yalnız dizindeki (koddaki) metinler değiştirilebilir
        abort_unless(collect(TextIndex::load())->contains('key', $data['key']), 422);

        if (blank($data['value']) || $data['value'] === $data['key']) {
            TextOverride::where('key_hash', sha1($data['key']))->get()->each->delete();
        } else {
            $override = TextOverride::where('key_hash', sha1($data['key']))->first() ?? new TextOverride(['key' => $data['key']]);
            $override->fill(['value' => $data['value'], 'updated_by' => $request->user()->id])->save();
        }

        return back()->with('status', __('Metin güncellendi.'));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
