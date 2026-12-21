<x-layouts.admin :title="__('Ana Sayfa Blokları')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <p class="mb-4 max-w-2xl text-sm text-muted">{{ __('Ana sayfa blokları yukarıdan aşağıya bu sırayla gösterilir. İçeriği boş olan bloklar (ör. eğitim yokken "Öne çıkan eğitimler") otomatik gizlenir.') }}</p>
    <div class="max-w-4xl space-y-3">
        @foreach ($blocks as $b)
            <x-ui.card padding="p-4"><details><summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3"><span class="font-medium">{{ $b->title ?: $b->type }} <span class="text-sm font-normal text-muted">· {{ $b->type }}</span></span><x-ui.badge :tone="$b->is_active ? 'success' : 'neutral'">{{ $b->is_active ? __('Açık') : __('Gizli') }}</x-ui.badge></summary>
                <div class="mt-4 space-y-3">
                    <form method="POST" action="{{ route('admin.home-blocks.update', $b) }}" class="space-y-3">@csrf @method('PUT')
                        <x-ui.input name="title" :label="__('Başlık')" :value="$b->title" />
                        <x-ui.textarea name="settings" :label="__('Ayarlar (JSON)')" rows="4">{{ json_encode($b->settings ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</x-ui.textarea>
                        <input type="hidden" name="is_active" value="0"><x-ui.checkbox name="is_active" :checked="$b->is_active">{{ __('Ana sayfada göster') }}</x-ui.checkbox>
                        <x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button></form>
                    <div class="flex gap-2">@foreach (['yukari' => '↑ '.__('Yukarı'), 'asagi' => '↓ '.__('Aşağı')] as $dir => $label)<form method="POST" action="{{ route('admin.home-blocks.move', $b) }}">@csrf<input type="hidden" name="yon" value="{{ $dir }}"><x-ui.button type="submit" size="sm" variant="secondary">{{ $label }}</x-ui.button></form>@endforeach</div>
                </div></details></x-ui.card>
        @endforeach
    </div>
</x-layouts.admin>
