<x-layouts.admin :title="__('Sık Sorulan Sorular')" :subtitle="__(':n soru', ['n' => $total])">
    <x-slot:actions><x-ui.button :href="url('/sss')" variant="secondary" size="sm" target="_blank">{{ __('SSS sayfası') }}</x-ui.button></x-slot:actions>
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <div class="w-full sm:w-72"><x-ui.input name="q" type="search" :value="$q" :placeholder="__('Soru veya yanıtta ara…')" aria-label="{{ __('Ara') }}" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Ara') }}</x-ui.button>
    </form>

    <div class="max-w-4xl space-y-8">
        @forelse ($faqs->groupBy(fn ($f) => $f->category ?: __('Genel')) as $group => $items)
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-muted">{{ $group }} <span class="font-normal">· {{ $items->count() }}</span></h2>
                <ul class="space-y-2">
                    @foreach ($items as $f)
                        <li class="rounded-lg border border-line bg-surface shadow-card">
                            <details>
                                <summary class="flex cursor-pointer items-center gap-3 p-3">
                                    <span class="min-w-0 flex-1 font-medium">{{ $f->question }}</span>
                                    @if ($f->show_on_courses)<x-ui.badge tone="brand">{{ __('Kurs sayfalarında') }}</x-ui.badge>@endif
                                    <x-ui.badge :tone="$f->is_published ? 'success' : 'neutral'">{{ $f->is_published ? __('Yayında') : __('Gizli') }}</x-ui.badge>
                                </summary>
                                <div class="border-t border-line p-4">
                                    @include('admin.content._faq-form', ['f' => $f, 'action' => route('admin.faqs.update', $f)])
                                    <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                                        @foreach (['yukari' => '↑ '.__('Yukarı'), 'asagi' => '↓ '.__('Aşağı')] as $dir => $label)
                                            <form method="POST" action="{{ route('admin.faqs.move', $f) }}">@csrf<input type="hidden" name="yon" value="{{ $dir }}"><x-ui.button type="submit" variant="secondary" size="sm">{{ $label }}</x-ui.button></form>
                                        @endforeach
                                        <form method="POST" action="{{ route('admin.faqs.destroy', $f) }}" class="ml-auto" onsubmit="return confirm(this.dataset.c)" data-c="{{ __('Soru silinsin mi?') }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button></form>
                                    </div>
                                </div>
                            </details>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <x-ui.empty :title="$q !== '' ? __('Sonuç yok') : __('Henüz soru yok')" />
        @endforelse

        <x-admin.section :title="__('Yeni soru')" icon="plus">
            @include('admin.content._faq-form', ['f' => new \App\Models\Faq(['is_published' => true]), 'action' => route('admin.faqs.store')])
        </x-admin.section>
    </div>
</x-layouts.admin>
