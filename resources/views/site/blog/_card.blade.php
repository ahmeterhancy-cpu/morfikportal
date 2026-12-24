{{-- Blog yazı kartı --}}
<x-ui.card :href="$post->url()" padding="p-0" class="flex h-full flex-col overflow-hidden">
    @if ($post->cover_path)
        <img src="{{ upload_url($post->cover_path) }}" alt="{{ $post->cover_alt ?? '' }}" loading="lazy" class="aspect-[16/9] w-full object-cover">
    @else
        <div class="grid aspect-[16/9] w-full place-items-center bg-brand-50 text-brand" aria-hidden="true"><x-layouts.icon name="file" class="size-10" /></div>
    @endif
    <div class="flex flex-1 flex-col p-4">
        @if ($post->category)<p class="text-xs font-medium uppercase tracking-wide text-accent">{{ $post->category->name }}</p>@endif
        <h3 class="mt-1 text-lg leading-snug">{{ $post->title }}</h3>
        <p class="mt-2 line-clamp-3 text-sm text-muted">{{ $post->summary(160) }}</p>
        <p class="mt-auto pt-4 text-xs text-muted">{{ tr_date($post->published_at) }} · {{ __(':n dk okuma', ['n' => $post->readingMinutes()]) }}</p>
    </div>
</x-ui.card>
