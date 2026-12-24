<x-layouts.admin :title="__('Blog kategorileri')">
    <x-slot:actions><x-ui.button :href="route('admin.posts.index')" variant="secondary" size="sm">{{ __('Yazılar') }}</x-ui.button></x-slot:actions>
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="max-w-3xl space-y-3">
        @foreach ($categories as $c)
            <div class="rounded-lg border border-line bg-surface shadow-card"><details>
                <summary class="flex cursor-pointer items-center gap-3 p-3"><span class="min-w-0 flex-1 font-medium">{{ $c->name }}</span><span class="text-sm text-muted">{{ __(':n yazı', ['n' => $c->posts_count]) }}</span></summary>
                <div class="border-t border-line p-4">
                    <form method="POST" action="{{ route('admin.post-categories.update', $c) }}" class="grid gap-3 sm:grid-cols-[1fr_7rem]">@csrf @method('PUT')
                        <x-ui.input name="name" :label="__('Ad')" :value="$c->name" required maxlength="120" />
                        <x-ui.input name="sort_order" type="number" min="0" :label="__('Sıra')" :value="$c->sort_order" />
                        <div class="sm:col-span-2"><x-ui.textarea name="description" :label="__('Açıklama')" rows="2" maxlength="500">{{ $c->description }}</x-ui.textarea></div>
                        <div><x-ui.button type="submit" size="sm">{{ __('Kaydet') }}</x-ui.button></div>
                    </form>
                    <form method="POST" action="{{ route('admin.post-categories.destroy', $c) }}" class="mt-3" onsubmit="return confirm(this.dataset.c)" data-c="{{ __('Kategori silinsin mi? Yazılar kategorisiz kalır.') }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button></form>
                </div>
            </details></div>
        @endforeach
        <x-admin.section :title="__('Yeni kategori')" icon="plus" class="!mt-8">
            <form method="POST" action="{{ route('admin.post-categories.store') }}" class="grid gap-3 sm:grid-cols-[1fr_7rem]">@csrf
                <x-ui.input name="name" :label="__('Ad')" required maxlength="120" />
                <x-ui.input name="sort_order" type="number" min="0" :label="__('Sıra')" value="0" />
                <div class="sm:col-span-2"><x-ui.textarea name="description" :label="__('Açıklama')" rows="2" maxlength="500"></x-ui.textarea></div>
                <div><x-ui.button type="submit" size="sm">{{ __('Ekle') }}</x-ui.button></div>
            </form>
        </x-admin.section>
    </div>
</x-layouts.admin>
