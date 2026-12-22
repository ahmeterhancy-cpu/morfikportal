<x-layouts.admin :title="__('Ürünler')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($lowStock)<x-ui.alert tone="warning" class="mb-4">{{ __(':n fiziksel üründe stok 3 veya altında.', ['n' => $lowStock]) }}</x-ui.alert>@endif
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap gap-2 text-sm" aria-label="{{ __('Ürün türü') }}">
            @foreach (['' => __('Tümü'), 'digital' => __('Dijital'), 'physical' => __('Fiziksel')] as $key => $label)
                <a href="{{ route('admin.products.index', $key ? ['tur' => $key] : []) }}" @class(['rounded-md border px-3 py-1.5', 'border-brand bg-brand text-white' => (string) $type === $key, 'border-line-strong hover:border-ink' => (string) $type !== $key])>{{ $label }}</a>
            @endforeach
        </nav>
        <x-ui.button :href="route('admin.products.create')" size="sm">{{ __('Yeni ürün') }}</x-ui.button>
    </div>
    <x-ui.card padding="p-0" class="overflow-x-auto">
        <table class="w-full min-w-[640px] text-sm">
            <thead class="border-b border-line text-left text-muted"><tr><th class="px-4 py-3 font-medium">{{ __('Ürün') }}</th><th class="px-4 py-3 font-medium">{{ __('Tür') }}</th><th class="px-4 py-3 font-medium">{{ __('Fiyat') }}</th><th class="px-4 py-3 font-medium">{{ __('Stok / dosya') }}</th><th class="px-4 py-3 font-medium">{{ __('Durum') }}</th></tr></thead>
            <tbody class="divide-y divide-line">
                @forelse ($products as $p)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('admin.products.edit', $p) }}" class="font-medium text-brand hover:underline">{{ $p->title }}</a>@if ($p->is_book) <x-ui.badge tone="neutral">{{ __('E-kitap') }}</x-ui.badge>@endif</td>
                        <td class="px-4 py-3">{{ $p->isPhysical() ? __('Fiziksel') : __('Dijital') }}</td>
                        <td class="px-4 py-3">{{ $p->price ? money($p->price) : '—' }}</td>
                        <td class="px-4 py-3">@if ($p->isPhysical())<span @class(['font-medium text-danger' => (int) $p->stock <= 3])>{{ (int) $p->stock }}</span>@else{{ $p->file_name ?: __('Dosya yok') }}@endif</td>
                        <td class="px-4 py-3">@if (! $p->is_published)<x-ui.badge tone="neutral">{{ __('Yayında değil') }}</x-ui.badge>@elseif ($p->isSellable())<x-ui.badge tone="success">{{ __('Satışta') }}</x-ui.badge>@else<x-ui.badge tone="warning">{{ $p->availabilityLabel() }}</x-ui.badge>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">{{ __('Henüz ürün yok.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-ui.card>
    <div class="mt-4">{{ $products->links() }}</div>
</x-layouts.admin>
