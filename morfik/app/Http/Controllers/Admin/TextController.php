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
        $onlyChanged = $request->boolean('degisen');
        $overrides = TextOverride::pluck('value', 'key');

        // Arama hem varsayılan metinde hem değiştirilmiş metinde yapılır
        $items = collect(TextIndex::load())
            ->when($area, fn ($c) => $c->where('area', $area))
            ->when($onlyChanged, fn ($c) => $c->filter(fn ($i) => $overrides->has($i['key'])))
            ->when($q !== '', fn ($c) => $c->filter(fn ($i) => mb_stripos($i['key'], $q) !== false || mb_stripos((string) $overrides->get($i['key'], ''), $q) !== false))
            ->values();

        $page = max(1, (int) $request->query('sayfa', 1));

        return view('admin.texts', [
            'items' => $items->forPage($page, 40), 'total' => $items->count(), 'page' => $page, 'perPage' => 40,
            'overrides' => $overrides, 'areas' => collect(TextIndex::load())->pluck('area')->unique()->sort()->values(), 'q' => $q, 'area' => $area,
            'onlyChanged' => $onlyChanged, 'changedCount' => $overrides->count(),
        ]);
    }

    public function update(Request $request)
    {
        $this->adminOnly($request);
        $data = $request->validate(['key' => ['required', 'string', 'max:5000'], 'value' => ['nullable', 'string', 'max:5000']]);

        // Yalnız dizindeki (koddaki) metinler değiştirilebilir
        abort_unless(collect(TextIndex::load())->contains('key', $data['key']), 422);

        // :ad gibi yer tutucular yeni metinde de kalmalı (yoksa değer kaybolur)
        if (filled($data['value']) && ($missing = $this->missingPlaceholders($data['key'], $data['value']))) {
            return back()->withErrors(['value' => __('Şu yer tutucular metinde kalmalı: :p', ['p' => implode(', ', $missing)])])->with('failed_key', $data['key']);
        }

        if (blank($data['value']) || $data['value'] === $data['key']) {
            TextOverride::where('key_hash', sha1($data['key']))->get()->each->delete();
        } else {
            $override = TextOverride::where('key_hash', sha1($data['key']))->first() ?? new TextOverride(['key' => $data['key']]);
            $override->fill(['value' => $data['value'], 'updated_by' => $request->user()->id])->save();
        }

        return back()->with('status', __('Metin güncellendi.'));
    }

    /** @return list<string> */
    private function missingPlaceholders(string $key, string $value): array
    {
        preg_match_all('/:([a-z_]+)/', $key, $m);

        return collect($m[1])->unique()->reject(fn ($p) => str_contains($value, ':'.$p))->map(fn ($p) => ':'.$p)->values()->all();
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
