<x-layouts.site :title="__('Bültenden ayrıldınız')" :noindex="true">
    <div class="container-page py-16">
        <div class="mx-auto max-w-xl text-center">
            <h1 class="text-3xl">{{ __('Bültenden ayrıldınız') }}</h1>
            <p class="mt-4 break-words text-muted">{{ __(':e adresine artık bülten gönderilmeyecek.', ['e' => $email]) }}</p>
            <div class="mt-8"><x-ui.button :href="url('/')" variant="secondary">{{ __('Ana sayfaya dön') }}</x-ui.button></div>
        </div>
    </div>
</x-layouts.site>
