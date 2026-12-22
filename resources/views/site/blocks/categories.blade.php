@php($categories = \App\Models\Category::whereHas('courses', fn ($c) => $c->published()->where('type', 'online'))->orderBy('sort_order')->get())
@if ($categories->isNotEmpty())
<section class="container-page pt-14">
    @if ($block->title)<x-site.section-title :title="$block->title" link="/egitimler" />@endif
    <div class="flex flex-wrap gap-2">@foreach ($categories as $c)<a href="{{ url('/egitimler?kategori='.$c->slug) }}" class="rounded-md border border-line-strong bg-surface px-4 py-2.5 text-[0.95rem] hover:border-brand hover:text-brand">{{ $c->name }}</a>@endforeach</div>
</section>
@endif
