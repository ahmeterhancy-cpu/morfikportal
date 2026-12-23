<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\ImageUpload;
use App\Support\Money;
use App\Support\Shares;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Mağaza ürünleri (yalnız yönetici). Dijital dosyalar özel diskte durur, doğrudan adresle açılmaz. */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $type = $request->query('tur');

        return view('admin.products.index', [
            'products' => Product::when(in_array($type, ['digital', 'physical'], true), fn ($q) => $q->where('type', $type))
                ->orderBy('sort_order')->orderByDesc('id')->paginate(25)->withQueryString(),
            'type' => $type,
            'lowStock' => Product::where('type', 'physical')->where('is_published', true)->where('stock', '<=', 3)->count(),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        return view('admin.products.form', ['product' => new Product(['type' => ProductType::Digital, 'is_published' => true]), 'instructors' => $this->instructors()]);
    }

    public function store(ProductRequest $request)
    {
        $product = Product::create($this->data($request) + ['slug' => $this->slug($request->input('title'))]);
        $this->files($request, $product);

        return redirect()->route('admin.products.edit', $product)->with('status', __('Ürün eklendi.'));
    }

    public function edit(Request $request, Product $product)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        return view('admin.products.form', [
            'product' => $product, 'instructors' => $this->instructors(),
            'sold' => OrderItem::where('purchasable_type', 'product')->where('purchasable_id', $product->id)->whereHas('order', fn ($q) => $q->where('status', 'paid'))->sum('quantity'),
        ]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        $product->update($this->data($request));
        $this->files($request, $product);

        return back()->with('status', __('Kaydedildi.'));
    }

    /** Satılmış ürün silinmez (alıcı indirmeye devam eder), yayından kaldırılır. */
    public function destroy(Request $request, Product $product)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        if (OrderItem::where('purchasable_type', 'product')->where('purchasable_id', $product->id)->exists()) {
            $product->update(['is_published' => false]);

            return redirect()->route('admin.products.index')->with('status', __('Ürün satılmış olduğu için yayından kaldırıldı.'));
        }
        ImageUpload::delete($product->cover_path);
        if ($product->file_path) {
            Storage::disk('local')->delete($product->file_path);
        }
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', __('Ürün silindi.'));
    }

    private function data(ProductRequest $request): array
    {
        $v = $request->validated();
        $type = ProductType::from($v['type']);
        $price = Money::parse($v['price']);
        $compare = filled($v['compare_price'] ?? null) ? Money::parse($v['compare_price']) : null;
        if ($compare !== null && $compare <= $price) {
            throw ValidationException::withMessages(['compare_price' => __('Eski fiyat, satış fiyatından yüksek olmalı (indirim göstermek için).')]);
        }

        return [
            'title' => $v['title'], 'type' => $type, 'author' => $v['author'] ?? null, 'summary' => $v['summary'] ?? null,
            'description' => $v['description'] ?? null, 'price' => $price, 'compare_price' => $compare,
            'stock' => $type === ProductType::Physical ? (int) $v['stock'] : null,
            'is_book' => $request->boolean('is_book') && $type === ProductType::Digital,
            'is_published' => $request->boolean('is_published'), 'sort_order' => (int) ($v['sort_order'] ?? 0),
            'instructor_id' => $v['instructor_id'] ?? null,
        ] + Shares::fromRequest($request);
    }

    private function files(ProductRequest $request, Product $product): void
    {
        if ($request->hasFile('cover')) {
            ImageUpload::delete($product->cover_path);
            $product->update(['cover_path' => ImageUpload::store($request->file('cover'), 'urunler', 1200)]);
        }
        if ($request->hasFile('file') && $product->isDigital()) {
            $file = $request->file('file');
            if ($product->file_path) {
                Storage::disk('local')->delete($product->file_path);
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $path = $file->storeAs('products', Str::lower(Str::random(32)).'.'.$ext, 'local');
            $product->update([
                'file_path' => $path,
                'file_name' => Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), '-', 'tr') ?: 'dosya', 80, '').'.'.$ext,
                'file_size' => $file->getSize(),
            ]);
        }
    }

    /** @return array<int, string> */
    private function instructors(): array
    {
        return User::role(['egitmen', 'yonetici'])->orderBy('name')->pluck('name', 'id')->all();
    }

    private function slug(string $title): string
    {
        $base = Str::slug($title, '-', 'tr') ?: 'urun';
        $slug = $base;
        for ($i = 2; Product::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
