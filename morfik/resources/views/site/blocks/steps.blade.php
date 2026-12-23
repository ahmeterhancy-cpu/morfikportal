@php($items = collect($block->settings['items'] ?? [])->filter(fn ($i) => filled($i['title'] ?? null)))
@if ($items->isNotEmpty())
<section class="container-page pt-14">
    @if ($block->title)<x-site.section-title :title="$block->title" />@endif
    <ol class="grid gap-4 md:grid-cols-3">
        @foreach ($items as $n => $item)
            <li class="relative rounded-lg border border-line bg-surface p-5 shadow-card"><span class="font-serif text-4xl font-semibold text-brand/25">{{ $n + 1 }}</span><h3 class="mt-1 text-lg">{{ $item['title'] }}</h3>@if (! empty($item['text']))<p class="mt-1.5 text-sm text-muted">{{ $item['text'] }}</p>@endif</li>
        @endforeach
    </ol>
</section>
@endif
