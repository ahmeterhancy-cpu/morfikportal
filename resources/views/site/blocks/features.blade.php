@php
    $items = collect($block->settings['items'] ?? [])->filter(fn ($i) => filled($i['title'] ?? null));
    $items = $items->reject(fn ($i) => ($i['feature'] ?? null) && ! feature($i['feature']));
@endphp
@if ($items->isNotEmpty())
<section class="container-page pt-14">
    @if ($block->title)<x-site.section-title :title="$block->title" />@endif
    <div @class(['grid gap-4 sm:grid-cols-2', 'lg:grid-cols-3' => $items->count() === 3 || $items->count() >= 5, 'lg:grid-cols-4' => $items->count() === 4, 'xl:grid-cols-5' => $items->count() === 5])>
        @foreach ($items as $item)
            <x-ui.card class="h-full"><span class="grid size-10 place-items-center rounded-md bg-brand-50 text-brand"><x-layouts.icon :name="$item['icon'] ?? 'book'" class="size-5" /></span>
                <h3 class="mt-4 text-lg">{{ $item['title'] }}</h3>@if (! empty($item['text']))<p class="mt-1.5 text-sm text-muted">{{ $item['text'] }}</p>@endif</x-ui.card>
        @endforeach
    </div>
</section>
@endif
