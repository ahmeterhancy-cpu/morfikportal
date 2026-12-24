@php($categories = \App\Models\Category::withCount(['courses as courses_count' => fn ($c) => $c->published()->whereIn('type', \App\Enums\CourseType::curriculumValues())])->whereHas('courses', fn ($c) => $c->published()->whereIn('type', \App\Enums\CourseType::curriculumValues()))->orderBy('sort_order')->get())
@if ($categories->isNotEmpty())
<section class="container-page pt-14">
    @if ($block->title)<x-site.section-title :title="$block->title" link="/egitimler" />@endif
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($categories as $c)
            <a href="{{ url('/egitimler?kategori='.$c->slug) }}" class="group block overflow-hidden rounded-lg border border-line bg-surface shadow-card transition-shadow hover:shadow-pop">
                <div class="aspect-[3/2] overflow-hidden bg-brand-50">@if ($c->image_path)<img src="{{ upload_url($c->image_path) }}" alt="" loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover:scale-105">@endif</div>
                <div class="p-3.5"><p class="font-medium">{{ $c->name }}</p><p class="text-sm text-muted">{{ __(':n eğitim', ['n' => $c->courses_count]) }}</p></div>
            </a>
        @endforeach
    </div>
</section>
@endif
