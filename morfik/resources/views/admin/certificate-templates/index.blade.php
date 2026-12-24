<x-layouts.admin :title="__('Sertifika şablonları')" :subtitle="__('Kurs ve etkinlik sertifikalarının görünümü')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.certificates.index')" size="sm" variant="secondary">{{ __('Sertifikalar') }}</x-ui.button>
        <x-ui.button :href="route('admin.certificate-templates.create')" size="sm">+ {{ __('Yeni şablon') }}</x-ui.button>
    </x-slot:actions>

    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="overflow-x-auto rounded-lg border border-line bg-surface shadow-card">
        <table class="w-full min-w-[44rem] text-sm">
            <thead class="border-b border-line text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Şablon') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Yerleşim') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Renk') }}</th>
                    <th class="px-4 py-3 text-right font-medium">{{ __('Kullanım') }}</th>
                    <th class="px-4 py-3"><span class="sr-only">{{ __('İşlemler') }}</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($templates as $tpl)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <span @class(['grid shrink-0 place-items-center rounded-sm border-2 bg-surface', $tpl->primary_color->borderClass(), 'h-8 w-11' => $tpl->orientation->value === 'landscape', 'h-11 w-8' => $tpl->orientation->value === 'portrait']) aria-hidden="true"><span class="h-0.5 w-4 rounded-full {{ $tpl->accent_color->swatchClass() }}"></span></span>
                                <span class="min-w-0">
                                    <a href="{{ route('admin.certificate-templates.edit', $tpl) }}" class="font-medium hover:text-brand">{{ $tpl->name }}</a>
                                    @if ($tpl->is_default)<x-ui.badge tone="brand" class="ml-1">{{ __('Varsayılan') }}</x-ui.badge>@endif
                                    <span class="block truncate text-xs text-muted">{{ $tpl->title }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $tpl->layout->label() }} · {{ $tpl->orientation->label() }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-4 rounded-full {{ $tpl->primary_color->swatchClass() }}" title="{{ $tpl->primary_color->label() }}"></span>
                                <span class="size-4 rounded-full {{ $tpl->accent_color->swatchClass() }}" title="{{ $tpl->accent_color->label() }}"></span>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-muted tabular-nums">{{ __(':c eğitim · :s sertifika', ['c' => $tpl->courses_count, 's' => $tpl->certificates_count]) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.certificate-templates.preview', $tpl) }}" target="_blank" rel="noopener" class="text-brand hover:underline">{{ __('Önizle') }}</a>
                                <span class="text-line-strong" aria-hidden="true">·</span>
                                <a href="{{ route('admin.certificate-templates.edit', $tpl) }}" class="text-brand hover:underline">{{ __('Düzenle') }}</a>
                                <span class="text-line-strong" aria-hidden="true">·</span>
                                <form method="POST" action="{{ route('admin.certificate-templates.duplicate', $tpl) }}">@csrf<button class="text-brand hover:underline">{{ __('Kopyala') }}</button></form>
                                @unless ($tpl->is_default)
                                    <span class="text-line-strong" aria-hidden="true">·</span>
                                    <form method="POST" action="{{ route('admin.certificate-templates.default', $tpl) }}">@csrf<button class="text-brand hover:underline">{{ __('Varsayılan yap') }}</button></form>
                                    @if ($tpl->courses_count === 0)
                                        <span class="text-line-strong" aria-hidden="true">·</span>
                                        <form method="POST" action="{{ route('admin.certificate-templates.destroy', $tpl) }}" onsubmit="return confirm('{{ __('Şablon silinsin mi?') }}')">@csrf @method('DELETE')<button class="text-danger hover:underline">{{ __('Sil') }}</button></form>
                                    @endif
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-muted">{{ __('Henüz şablon yok. Şablon yoksa sertifikalar standart görünümle üretilir.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.admin>
