<x-layouts.admin :title="__('Danışmanlık')" :subtitle="__('Paketler ve görüşme hakları')">
    <x-slot:actions><x-ui.button href="#yeni-paket" size="sm"><x-layouts.icon name="plus" class="size-4" />{{ __('Yeni paket') }}</x-ui.button></x-slot:actions>
    @include('admin.consulting._tabs', ['tab' => 'paketler'])
    <div class="max-w-4xl space-y-4">
        @foreach ($packages->groupBy(fn ($p) => $p->category?->value ?? 'danismanlik') as $cat => $group)
            <h2 class="pt-2 text-lg">{{ \App\Enums\ConsultingCategory::from($cat)->label() }}</h2>
        @foreach ($group as $p)
            <x-ui.card padding="p-4"><details><summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3"><span class="font-medium">{{ $p->title }} <span class="text-sm font-normal text-muted">· {{ money($p->price) }} · {{ $p->sessions_count }}×{{ $p->duration_minutes }} dk · {{ __(':n satış', ['n' => $p->credits_count]) }}</span></span><x-ui.badge :tone="$p->is_active ? 'success' : 'neutral'">{{ $p->is_active ? __('Satışta') : __('Pasif') }}</x-ui.badge></summary>
                <div class="mt-4">@include('admin.consulting._package-form', ['action' => route('admin.consulting.packages.update', $p), 'method' => 'PUT', 'p' => $p, 'instructors' => $instructors])
                    <form method="POST" action="{{ route('admin.consulting.packages.destroy', $p) }}" class="mt-3" onsubmit="return confirm('{{ __('Paket silinsin mi? Satılmışsa pasife alınır.') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button></form></div></details></x-ui.card>
        @endforeach
        @endforeach
        <x-ui.card id="yeni-paket" class="scroll-mt-24"><h2 class="text-lg">{{ __('Yeni paket') }}</h2><div class="mt-3">@include('admin.consulting._package-form', ['action' => route('admin.consulting.packages.store'), 'method' => 'POST', 'p' => null, 'instructors' => $instructors])</div></x-ui.card>
    </div>
</x-layouts.admin>
