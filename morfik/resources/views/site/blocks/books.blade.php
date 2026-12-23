@if ($books->isNotEmpty())
@php($shop = feature('shop'))
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title" :link="$shop ? '/magaza?tur=kitap' : '/kitaplar'" />
    <div class="grid grid-cols-2 gap-5 md:grid-cols-4">
        @foreach ($books as $book)
            <a href="{{ $shop ? url('/magaza/'.$book->slug) : url('/kitaplar') }}" class="block">
                <div class="aspect-[3/4] overflow-hidden rounded-md border border-line bg-brand-50">@if ($book->cover_path)<img src="{{ upload_url($book->cover_path) }}" alt="{{ $book->title }}" loading="lazy" class="size-full object-cover">@endif</div>
                <p class="mt-2 text-sm font-medium">{{ $book->title }}</p>
                @if ($shop && $book->isSellable())<p class="text-sm text-muted">{{ money($book->price) }}</p>@endif
            </a>
        @endforeach
    </div>
</section>
@endif
