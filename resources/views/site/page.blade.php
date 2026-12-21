<x-layouts.site :title="$page->title">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[$page->title => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ $page->title }}</h1>
        <div class="prose-morfik mt-6">{!! $page->body !!}</div>
    </div>
</x-layouts.site>
