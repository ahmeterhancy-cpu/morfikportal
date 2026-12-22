<x-layouts.site :title="$tab === 'kitap' ? __('Kitaplar') : __('Mağaza')" :description="__('E-kitaplar, dijital ürünler ve kargoyla gönderilen ürünler.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="$tab === 'kitap' ? [__('Mağaza') => url('/magaza'), __('Kitaplar') => null] : [__('Mağaza') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ $tab === 'kitap' ? __('Kitaplar') : __('Mağaza') }}</h1>
        <p class="mt-3 max-w-2xl text-muted">{{ __('Dijital ürünler ödemeden hemen sonra panelinizden indirilir; fiziksel ürünler KKTC ve Türkiye\'ye kargoyla gönderilir.') }}</p>

        <nav class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('Ürün türü') }}">
            @foreach (['tumu' => __('Tümü'), 'kitap' => __('Kitaplar'), 'dijital' => __('Dijital ürünler'), 'fiziksel' => __('Fiziksel ürünler')] as $key => $label)
                <a href="{{ url('/magaza'.($key === 'tumu' ? '' : '?tur='.$key)) }}" @class(['rounded-md border px-4 py-2 text-sm', 'border-brand bg-brand text-white' => $tab === $key, 'border-line-strong hover:border-brand hover:text-brand' => $tab !== $key]) @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-8 md:grid-cols-3 lg:grid-cols-4">
            @forelse ($products as $product)
                @include('site.shop._card', ['product' => $product])
            @empty
                <div class="col-span-full"><x-ui.empty :title="__('Bu bölümde henüz ürün yok')" /></div>
            @endforelse
        </div>
        <div class="mt-8">{{ $products->links() }}</div>
    </div>
</x-layouts.site>
