<section class="container-page pt-14">
    <div class="rounded-lg border border-line bg-surface p-8 md:p-10">
        <h2 class="text-2xl">{{ $block->title }}</h2>
        <p class="mt-2 text-muted">{{ __('Yeni eğitim ve etkinliklerden ilk siz haberdar olun.') }}</p>
        @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
        <div class="mt-5 max-w-lg"><x-site.newsletter /></div>
    </div>
</section>
