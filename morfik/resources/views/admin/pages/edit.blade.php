@php($creating = ! $page->exists)
@php($legal = $page->kind === 'legal')
<x-layouts.admin :title="$creating ? __('Yeni sayfa') : $page->title" :subtitle="$legal ? __('Yasal metin · sürüm :v', ['v' => $page->version]) : ($creating ? null : parse_url($page->publicUrl(), PHP_URL_PATH))">
    <x-slot:actions>
        <x-ui.button :href="route('admin.pages')" variant="secondary" size="sm">{{ __('Listeye dön') }}</x-ui.button>
        @if (! $creating && $page->status === \App\Enums\PageStatus::Published)<x-ui.button :href="$page->publicUrl()" variant="secondary" size="sm" target="_blank">{{ __('Görüntüle') }}</x-ui.button>@endif
        <x-ui.button type="submit" form="sayfa-form" size="sm">{{ __('Kaydet') }}</x-ui.button>
    </x-slot:actions>
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <form id="sayfa-form" method="POST" action="{{ $creating ? route('admin.pages.store') : route('admin.pages.update', $page) }}" class="min-w-0 space-y-6">@csrf @if (! $creating) @method('PUT') @endif
            <x-admin.section :title="__('İçerik')" icon="file">
                <div class="space-y-4">
                    <x-ui.input name="title" :label="__('Başlık')" :value="$page->title" required maxlength="200" />
                    @if ($creating || ! $page->isSystem())<x-ui.input name="slug" :label="__('Adres: /sayfa/…')" :value="$page->slug" maxlength="120" placeholder="ornek-sayfa" class="font-mono text-sm" />@endif
                    <x-ui.textarea name="body" :label="__('İçerik (HTML: p, ul, ol, h2-h4, a, strong, em)')" rows="20" class="font-mono text-sm">{{ $page->body }}</x-ui.textarea>
                </div>
            </x-admin.section>
            @if (! $legal)
                <x-admin.section :title="__('Arama motoru')" icon="chart">
                    <div class="space-y-4">
                        <x-ui.input name="meta_title" :label="__('SEO başlığı')" :value="$page->meta_title" maxlength="70" />
                        <x-ui.textarea name="meta_description" :label="__('SEO açıklaması')" rows="2" maxlength="300">{{ $page->meta_description }}</x-ui.textarea>
                    </div>
                </x-admin.section>
            @endif
        </form>

        <div class="space-y-6">
            <x-admin.section :title="__('Yayın')" icon="calendar">
                <div class="space-y-4">
                    <x-ui.select name="status" form="sayfa-form" :label="__('Durum')" :value="$page->status?->value ?? 'draft'" :options="\App\Enums\PageStatus::options()" />
                    @if ($legal)
                        <x-ui.textarea name="note" form="sayfa-form" :label="__('Değişiklik notu (sürüm arşivine yazılır)')" rows="2" maxlength="1000"></x-ui.textarea>
                        <p class="text-sm text-muted">{{ __('Yayımlanmış metni değiştirirseniz sürüm numarası artar; eski sürüm arşivde kalır.') }}</p>
                    @else
                        <div class="divide-y divide-line rounded-md border border-line px-3"><x-ui.switch name="show_in_footer" form="sayfa-form" :checked="(bool) $page->show_in_footer">{{ __('Alt bilgide göster') }}</x-ui.switch></div>
                    @endif
                    <x-ui.button type="submit" form="sayfa-form" class="w-full">{{ __('Kaydet') }}</x-ui.button>
                </div>
            </x-admin.section>

            @if ($legal)
                <x-admin.section :title="__('Sürüm arşivi')" icon="layers">
                    @if ($versions->isEmpty())
                        <p class="text-sm text-muted">{{ __('Henüz yayımlanmış sürüm yok.') }}</p>
                    @else
                        <ul class="-my-2 divide-y divide-line">
                            @foreach ($versions as $v)
                                <li class="py-2 text-sm">
                                    <a href="{{ route('admin.pages.version', [$page, $v->version]) }}" class="font-medium text-brand hover:underline">v{{ $v->version }}</a>
                                    <span class="text-muted">· {{ $v->published_at?->format('d.m.Y H:i') }}@if ($v->publisher) · {{ $v->publisher->name }}@endif</span>
                                    @if (isset($acceptances[(string) $v->version]))<span class="block text-xs text-muted">{{ __(':n kayıt onayı', ['n' => $acceptances[(string) $v->version]]) }}</span>@endif
                                    @if ($v->note)<span class="block text-xs text-muted">{{ $v->note }}</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-admin.section>
            @elseif (! $creating && ! $page->isSystem())
                <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" onsubmit="return confirm(this.dataset.c)" data-c="{{ __('Sayfa silinsin mi?') }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sayfayı sil') }}</x-ui.button></form>
            @endif
        </div>
    </div>
</x-layouts.admin>
