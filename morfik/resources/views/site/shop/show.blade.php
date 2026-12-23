<x-layouts.site :title="$product->title" :description="\Illuminate\Support\Str::limit((string) $product->summary, 155)" :image="$product->cover_path ? upload_url($product->cover_path) : null">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Mağaza') => url('/magaza'), $product->title => null]" />
        @if (session('cart_error'))<x-ui.alert tone="danger" class="mt-4">{{ session('cart_error') }}</x-ui.alert>@endif

        <div class="mt-6 grid gap-10 md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <div>
                <div class="aspect-[3/4] overflow-hidden rounded-lg border border-line bg-brand-50">
                    @if ($product->cover_path)<img src="{{ upload_url($product->cover_path) }}" alt="{{ $product->title }}" class="size-full object-cover">
                    @else<div class="grid size-full place-items-center text-brand"><x-layouts.icon :name="$product->isPhysical() ? 'box' : 'download'" class="size-16" /></div>@endif
                </div>
            </div>

            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-brand">{{ $product->is_book ? __('E-kitap') : ($product->isPhysical() ? __('Fiziksel ürün') : __('Dijital ürün')) }}</p>
                <h1 class="mt-2 text-3xl md:text-4xl">{{ $product->title }}</h1>
                @if ($product->author)<p class="mt-2 text-muted">{{ $product->author }}</p>@endif
                @if ($product->summary)<p class="mt-4 text-lg">{{ $product->summary }}</p>@endif

                <x-ui.card class="mt-6 space-y-4">
                    @if ($product->price > 0)
                        <p class="text-3xl font-semibold">{{ money($product->price) }}@if ($product->compare_price > $product->price) <span class="ml-2 text-lg font-normal text-muted line-through">{{ money($product->compare_price) }}</span>@endif</p>
                    @endif

                    @if ($owned)
                        <x-ui.alert tone="success">{{ __('Bu ürüne sahipsiniz.') }} <a href="{{ url('/panel/dosyalarim') }}" class="underline">{{ __('Dosyalarım\'dan indirin') }}</a></x-ui.alert>
                    @elseif ($product->isSellable())
                        <x-site.buy-button type="product" :id="$product->id" size="lg" />
                    @else
                        <p class="rounded-md bg-paper px-4 py-3 text-center font-medium text-muted">{{ $product->availabilityLabel() }}</p>
                    @endif

                    <ul class="space-y-2 text-sm text-muted">
                        @if ($product->isDigital())
                            <li class="flex gap-2"><x-layouts.icon name="download" class="size-4 shrink-0 text-brand" />{{ __('Ödeme onaylanınca Panelim › Dosyalarım\'dan istediğiniz zaman indirebilirsiniz.') }}</li>
                            @if ($product->file_name)<li class="flex gap-2"><x-layouts.icon name="book" class="size-4 shrink-0 text-brand" />{{ strtoupper(pathinfo($product->file_name, PATHINFO_EXTENSION)) }}@if ($product->file_size) · {{ number_format($product->file_size / 1048576, 1, ',', '.') }} MB @endif</li>@endif
                            <li class="flex gap-2"><x-layouts.icon name="shield" class="size-4 shrink-0 text-brand" />{{ __('Kişisel kullanım içindir; PDF dosyalara alıcının adı işlenir.') }}</li>
                        @else
                            <li class="flex gap-2"><x-layouts.icon name="box" class="size-4 shrink-0 text-brand" />{{ __('KKTC ve Türkiye\'ye kargoyla gönderilir. Kargo ücreti ödemede bölgeye göre eklenir.') }}</li>
                            @if ($product->isSellable() && $product->stock <= 5)<li class="flex gap-2 font-medium text-accent"><x-layouts.icon name="calendar" class="size-4 shrink-0" />{{ __('Stokta son :n adet', ['n' => $product->stock]) }}</li>@endif
                        @endif
                    </ul>
                </x-ui.card>

                @if ($product->description)
                    <section class="mt-8"><h2 class="text-xl">{{ __('Ürün hakkında') }}</h2><div class="mt-3 space-y-3 text-[0.97rem] leading-relaxed">{!! nl2br(e($product->description)) !!}</div></section>
                @endif
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-14"><h2 class="text-2xl">{{ __('Benzer ürünler') }}</h2>
                <div class="mt-6 grid grid-cols-2 gap-x-5 gap-y-8 md:grid-cols-4">@foreach ($related as $r)@include('site.shop._card', ['product' => $r])@endforeach</div>
            </section>
        @endif
    </div>
</x-layouts.site>
