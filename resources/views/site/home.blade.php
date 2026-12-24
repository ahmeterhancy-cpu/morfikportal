<x-layouts.site :description="setting('site.tagline')">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'Organization', 'name' => setting('company.title', config('app.name')), 'url' => url('/')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    </x-slot:head>
    <x-site.intro />
    <x-site.announcement-popup />
    @foreach ($blocks as $block)
        @includeIf('site.blocks.'.$block->type, ['block' => $block] + \App\Http\Controllers\Site\PageController::blockData($block))
    @endforeach
</x-layouts.site>
