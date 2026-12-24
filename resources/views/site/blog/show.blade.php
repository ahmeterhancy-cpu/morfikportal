<x-layouts.site :title="$post->seo_title ?: $post->title" :description="$post->seo_description ?: $post->summary(160)" :image="$post->cover_path ? upload_url($post->cover_path) : null" :noindex="$preview">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode(array_filter(['@'.'context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post->title, 'description' => $post->summary(160), 'datePublished' => $post->published_at?->toAtomString(), 'dateModified' => $post->updated_at?->toAtomString(), 'image' => $post->cover_path ? upload_url($post->cover_path) : null, 'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author->name] : null, 'publisher' => ['@type' => 'Organization', 'name' => setting('company.title', config('app.name'))], 'mainEntityOfPage' => $post->url()]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    </x-slot:head>
    @if ($preview)<div class="border-b border-warning/30 bg-warning-50 py-2 text-center text-sm text-warning">{{ $post->isScheduled() ? __('Planlı yazı önizlemesi: :d tarihinde yayımlanacak.', ['d' => $post->published_at->format('d.m.Y H:i')]) : __('Taslak önizleme: bu yazı sitede görünmüyor.') }}</div>@endif
    <article class="container-page py-10">
        <x-ui.breadcrumb :items="array_filter([__('Blog') => url('/blog'), ($post->category?->name ?? '') => $post->category ? url('/blog/kategori/'.$post->category->slug) : null, $post->title => null], fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH)" />
        <div class="mx-auto mt-6 max-w-3xl">
            @if ($post->category)<p class="text-sm font-medium uppercase tracking-wide text-accent">{{ $post->category->name }}</p>@endif
            <h1 class="mt-2 text-3xl md:text-5xl">{{ $post->title }}</h1>
            <p class="mt-4 text-sm text-muted">@if ($post->published_at){{ tr_date_long($post->published_at) }} · @endif{{ __(':n dk okuma', ['n' => $post->readingMinutes()]) }}@if ($post->author) · {{ $post->author->name }}@endif</p>
            @if ($post->cover_path)<img src="{{ upload_url($post->cover_path) }}" alt="{{ $post->cover_alt ?? '' }}" class="mt-8 aspect-[16/9] w-full rounded-lg object-cover">@endif
            @if ($post->excerpt)<p class="mt-8 text-lg text-ink/80">{{ $post->excerpt }}</p>@endif
            <div class="prose-morfik mt-6">{!! $post->body !!}</div>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-16">
                <x-site.section-title :title="__('Diğer yazılar')" link="/blog" />
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($related as $item)@include('site.blog._card', ['post' => $item])@endforeach</div>
            </section>
        @endif
    </article>
</x-layouts.site>
