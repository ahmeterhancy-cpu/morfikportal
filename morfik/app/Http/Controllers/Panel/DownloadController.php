<?php

namespace App\Http\Controllers\Panel;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Shop\PdfWatermark;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** Satın alınan dijital ürünler: sınırsız indirme, kişiye özel kısa süreli bağlantı, PDF'e alıcı filigranı. */
class DownloadController extends Controller
{
    public function index(Request $request)
    {
        $items = OrderItem::with('order')->where('purchasable_type', 'product')
            ->whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id)->where('status', OrderStatus::Paid->value))
            ->latest('id')->get();
        $products = Product::whereIn('id', $items->pluck('purchasable_id'))->where('type', 'digital')->get()->keyBy('id');

        $rows = $items->unique('purchasable_id')->map(fn ($item) => ($p = $products->get($item->purchasable_id)) ? [
            'product' => $p, 'bought_at' => $item->order->paid_at,
            // 15 dk geçerli imzalı bağlantı; yine de oturum ve sahiplik ayrıca kontrol edilir
            'url' => $p->file_path ? URL::temporarySignedRoute('panel.downloads.file', now()->addMinutes(15), ['product' => $p->id]) : null,
        ] : null)->filter()->values();

        return view('panel.downloads', ['rows' => $rows]);
    }

    public function download(Request $request, Product $product, PdfWatermark $watermark)
    {
        $user = $request->user();
        abort_unless($product->isDigital() && $product->file_path && $product->ownedBy($user), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($product->file_path), 404);

        $name = $product->file_name ?: Str::slug($product->title).'.'.pathinfo($product->file_path, PATHINFO_EXTENSION);

        if ($product->isPdf()) {
            $text = __(':n · :e · :d tarihinde indirildi · Kişisel kullanım içindir, paylaşılamaz.', ['n' => $user->name, 'e' => $user->email, 'd' => now()->format('d.m.Y H:i')]);
            if (($bytes = $watermark->apply($disk->path($product->file_path), $text)) !== null) {
                return response($bytes, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="'.Str::ascii($name).'"',
                    'Cache-Control' => 'private, no-store',
                ]);
            }
        }

        return $disk->download($product->file_path, $name, ['Cache-Control' => 'private, no-store']);
    }
}
