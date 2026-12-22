@php($editing = $product->exists)
<x-layouts.admin :title="$editing ? $product->title : __('Yeni ürün')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <p class="mb-4 text-sm"><a href="{{ route('admin.products.index') }}" class="text-muted hover:text-ink">← {{ __('Ürünler') }}</a>@if ($editing && $product->is_published) · <a href="{{ url('/magaza/'.$product->slug) }}" target="_blank" class="text-brand underline">{{ __('Mağazada gör') }}</a>@endif</p>

    <form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data"
        class="grid max-w-5xl gap-6 lg:grid-cols-3" x-data="{ type: @js(old('type', $product->type?->value ?? 'digital')) }">
        @csrf @if ($editing) @method('PUT') @endif
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card class="space-y-4">
                <x-ui.input name="title" :label="__('Ürün adı')" :value="old('title', $product->title)" required />
                <fieldset><legend class="mb-2 text-sm font-medium">{{ __('Ürün türü') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Enums\ProductType::options() as $value => $label)
                            <label class="cursor-pointer"><input type="radio" name="type" value="{{ $value }}" x-model="type" class="peer sr-only"><span class="block rounded-md border border-line-strong px-4 py-2 text-sm peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand/40">{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <div x-show="type === 'digital'"><input type="hidden" name="is_book" value="0"><x-ui.checkbox name="is_book" :checked="old('is_book', $product->is_book)">{{ __('Bu bir e-kitap (Kitaplar bölümünde görünür)') }}</x-ui.checkbox></div>
                <x-ui.input name="author" :label="__('Yazar / üretici (isteğe bağlı)')" :value="old('author', $product->author)" />
                <x-ui.textarea name="summary" :label="__('Kısa açıklama (liste ve paylaşımda görünür)')" rows="2">{{ old('summary', $product->summary) }}</x-ui.textarea>
                <x-ui.textarea name="description" :label="__('Ayrıntılı açıklama')" rows="8">{{ old('description', $product->description) }}</x-ui.textarea>
            </x-ui.card>

            <x-ui.card class="space-y-4" x-show="type === 'digital'">
                <h2 class="text-lg">{{ __('İndirilecek dosya') }}</h2>
                @if ($product->file_path)<p class="text-sm">{{ __('Yüklü dosya') }}: <strong>{{ $product->file_name }}</strong>@if ($product->file_size) · {{ number_format($product->file_size / 1048576, 1, ',', '.') }} MB @endif</p>@endif
                <div><label for="file" class="mb-1.5 block text-sm font-medium">{{ $product->file_path ? __('Dosyayı değiştir') : __('Dosya yükle') }}</label>
                    <input id="file" type="file" name="file" accept=".pdf,.epub,.zip,.mp3,.m4a,.mp4" class="block w-full text-sm">
                    <p class="mt-1 text-xs text-muted">{{ __('PDF, EPUB, ZIP, MP3, M4A veya MP4; en çok 100 MB. Dosya herkese açık klasörde durmaz, yalnız satın alan kişi panelinden indirir. PDF\'lere alıcının adı işlenir.') }}</p>
                    @error('file')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror</div>
            </x-ui.card>
        </div>

        <aside class="space-y-6">
            <x-ui.card class="space-y-4">
                <x-ui.input name="price" :label="__('Fiyat (₺, KDV dahil)')" :value="old('price', $product->price ? number_format($product->price / 100, 2, ',', '.') : '')" inputmode="decimal" required />
                <x-ui.input name="compare_price" :label="__('Eski fiyat (indirim göstermek için)')" :value="old('compare_price', $product->compare_price ? number_format($product->compare_price / 100, 2, ',', '.') : '')" inputmode="decimal" />
                <div x-show="type === 'physical'"><x-ui.input name="stock" type="number" min="0" :label="__('Stok adedi')" :value="old('stock', $product->stock ?? 0)" x-bind:required="type === 'physical'" /></div>
                @if (! empty($sold))<p class="text-sm text-muted">{{ __('Satılan: :n adet', ['n' => $sold]) }}</p>@endif
                <x-ui.input name="sort_order" type="number" min="0" :label="__('Sıra')" :value="old('sort_order', $product->sort_order ?? 0)" />
                <input type="hidden" name="is_published" value="0"><x-ui.checkbox name="is_published" :checked="old('is_published', $product->is_published)">{{ __('Mağazada yayında') }}</x-ui.checkbox>
                <p class="text-xs text-muted">{{ __('Fiyatı 0 olan, dosyası yüklenmemiş (dijital) veya stoğu biten (fiziksel) ürün yayında görünür ama satın alınamaz.') }}</p>
            </x-ui.card>
            <x-ui.card class="space-y-3">
                <h2 class="text-lg">{{ __('Kapak görseli') }}</h2>
                @if ($product->cover_path)<img src="{{ upload_url($product->cover_path) }}" alt="" class="aspect-[3/4] w-32 rounded object-cover">@endif
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm" aria-label="{{ __('Kapak görseli') }}">
            </x-ui.card>
            <x-ui.card class="space-y-4">
                <x-ui.select name="instructor_id" :label="__('Eğitmen / yazar (pay için)')" :value="old('instructor_id', $product->instructor_id)" :options="$instructors" :placeholder="__('Atanmamış (pay oluşmaz)')" />
                @include('admin._shares', ['model' => $product])
            </x-ui.card>
            <x-ui.button type="submit" class="w-full">{{ $editing ? __('Kaydet') : __('Ürünü ekle') }}</x-ui.button>
        </aside>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="mt-6" onsubmit="return confirm('{{ __('Ürün silinsin mi? Satılmışsa yalnız yayından kaldırılır.') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Ürünü sil') }}</x-ui.button></form>
    @endif
</x-layouts.admin>
