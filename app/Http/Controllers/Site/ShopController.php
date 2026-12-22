<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /** Sekmeler: tumu | kitap | dijital | fiziksel */
    public const TABS = ['tumu', 'kitap', 'dijital', 'fiziksel'];

    public function index(Request $request)
    {
        $tab = in_array($request->query('tur'), self::TABS, true) ? $request->query('tur') : 'tumu';

        $products = Product::published()
            ->when($tab === 'kitap', fn ($q) => $q->where('is_book', true))
            ->when($tab === 'dijital', fn ($q) => $q->where('type', 'digital')->where('is_book', false))
            ->when($tab === 'fiziksel', fn ($q) => $q->where('type', 'physical'))
            ->orderBy('sort_order')->orderByDesc('id')
            ->paginate(12)->withQueryString();

        return view('site.shop.index', ['products' => $products, 'tab' => $tab]);
    }

    public function show(Request $request, string $slug)
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();

        return view('site.shop.show', [
            'product' => $product,
            'owned' => $product->isDigital() && $product->ownedBy($request->user()),
            'related' => Product::published()->whereKeyNot($product->id)->where('type', $product->type->value)->orderBy('sort_order')->limit(4)->get(),
        ]);
    }
}
