{{-- Mağaza ürün kartı --}}
<a href="{{ url('/magaza/'.$product->slug) }}" class="group block">
    <div class="relative aspect-[3/4] overflow-hidden rounded-md border border-line bg-brand-50">
        @if ($product->cover_path)<img src="{{ upload_url($product->cover_path) }}" alt="" loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.02] motion-reduce:transition-none">
        @else<div class="grid size-full place-items-center text-brand"><x-layouts.icon :name="$product->isPhysical() ? 'box' : 'download'" class="size-10" /></div>@endif
        @if ($label = $product->availabilityLabel())<span class="absolute left-2 top-2 rounded bg-surface/95 px-2 py-1 text-xs font-medium text-ink">{{ $label }}</span>@endif
    </div>
    <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-brand">{{ $product->is_book ? __('E-kitap') : ($product->isPhysical() ? __('Kargoyla gönderilir') : __('Dijital ürün')) }}</p>
    <h2 class="mt-1 text-base font-semibold leading-snug group-hover:text-brand">{{ $product->title }}</h2>
    @if ($product->author)<p class="text-sm text-muted">{{ $product->author }}</p>@endif
    @if ($product->price > 0)
        <p class="mt-1 font-semibold">{{ money($product->price) }}@if ($product->compare_price > $product->price) <span class="ml-1 text-sm font-normal text-muted line-through">{{ money($product->compare_price) }}</span>@endif</p>
    @endif
</a>
