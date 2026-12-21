<x-layouts.site :title="__('Kitaplar')" :description="__('Kitap tanıtımları.')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Kitaplar') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Kitaplar') }}</h1>
        <div class="mt-8 grid grid-cols-2 gap-6 md:grid-cols-3 lg:grid-cols-4">
            @forelse ($books as $book)
                <article>
                    <div class="aspect-[3/4] overflow-hidden rounded-md border border-line bg-brand-50">@if ($book->cover_path)<img src="{{ upload_url($book->cover_path) }}" alt="{{ $book->title }}" loading="lazy" class="size-full object-cover">@endif</div>
                    <h2 class="mt-3 text-lg">{{ $book->title }}</h2>
                    @if ($book->author)<p class="text-sm text-muted">{{ $book->author }}</p>@endif
                    @if ($book->summary)<p class="mt-2 text-sm">{{ $book->summary }}</p>@endif
                </article>
            @empty
                <div class="col-span-full"><x-ui.empty :title="__('Henüz kitap eklenmedi')" /></div>
            @endforelse
        </div>
    </div>
</x-layouts.site>
