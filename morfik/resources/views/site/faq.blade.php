<x-layouts.site :title="__('Sık sorulan sorular')">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $groups->flatten()->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->values()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    </x-slot:head>
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Sık sorulan sorular') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Sık sorulan sorular') }}</h1>
        <div class="mt-8 max-w-3xl space-y-10">
            @forelse ($groups as $group => $faqs)
                <section><h2 class="mb-2 text-xl">{{ $group }}</h2><div class="border-t border-line">@foreach ($faqs as $faq)<x-ui.accordion :title="$faq->question">{{ $faq->answer }}</x-ui.accordion>@endforeach</div></section>
            @empty
                <x-ui.empty :title="__('Henüz soru eklenmedi')" />
            @endforelse
        </div>
    </div>
</x-layouts.site>
