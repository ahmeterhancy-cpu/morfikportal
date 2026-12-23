<x-layouts.admin :title="$page->title">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="max-w-4xl space-y-4">@csrf @method('PUT')
        <x-ui.input name="title" :label="__('Başlık')" :value="$page->title" required />
        <x-ui.textarea name="body" :label="__('İçerik (HTML: p, ul, ol, h2-h4, a, strong, em)')" rows="20">{{ $page->body }}</x-ui.textarea>
        <x-ui.select name="status" :label="__('Durum')" :value="$page->status->value" :options="\App\Enums\PageStatus::options()" />
        @if ($page->kind === 'legal')<p class="text-sm text-muted">{{ __('Sürüm :v. Yayımlanmış bir yasal metni değiştirirseniz sürüm numarası artar.', ['v' => $page->version]) }}</p>@endif
        <div class="flex gap-3"><x-ui.button type="submit">{{ __('Kaydet') }}</x-ui.button><x-ui.button :href="route('admin.pages')" variant="ghost">{{ __('Listeye dön') }}</x-ui.button></div>
    </form>
</x-layouts.admin>
