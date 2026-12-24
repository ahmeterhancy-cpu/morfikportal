@if ($reviews->isNotEmpty())
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title" />
    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($reviews as $review)
            <x-ui.card><p class="text-accent" aria-label="{{ $review->rating }}/5">{{ str_repeat('★', $review->rating) }}</p><p class="mt-2 text-[0.95rem]">{{ $review->body }}</p><p class="mt-4 text-sm text-muted">{{ $review->user?->name }}@if ($review->course) · {{ $review->course->title }}@endif</p></x-ui.card>
        @endforeach
    </div>
</section>
@endif
