@if ($profiles->isNotEmpty())
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title" link="/egitmenler" />
    <div class="grid grid-cols-2 gap-5 md:grid-cols-4">
        @foreach ($profiles as $p)
            <a href="{{ url('/egitmenler/'.$p->slug) }}" class="group block text-center">
                <x-site.avatar :profile="$p" class="mx-auto aspect-square w-full max-w-[12rem] rounded-full text-4xl transition-transform group-hover:scale-[1.03]" />
                <h3 class="mt-3 text-lg group-hover:text-brand">{{ $p->name }}</h3>
                @if ($p->headline)<p class="text-sm text-muted">{{ $p->headline }}</p>@endif
            </a>
        @endforeach
    </div>
</section>
@endif
