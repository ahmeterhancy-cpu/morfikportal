@if ($books->isNotEmpty())
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title" link="/kitaplar" />
    <div class="grid grid-cols-2 gap-5 md:grid-cols-4">
        @foreach ($books as $book)
            <a href="{{ url('/kitaplar') }}" class="block"><div class="aspect-[3/4] overflow-hidden rounded-md border border-line bg-brand-50">@if ($book->cover_path)<img src="{{ upload_url($book->cover_path) }}" alt="{{ $book->title }}" loading="lazy" class="size-full object-cover">@endif</div><p class="mt-2 text-sm font-medium">{{ $book->title }}</p></a>
        @endforeach
    </div>
</section>
@endif
