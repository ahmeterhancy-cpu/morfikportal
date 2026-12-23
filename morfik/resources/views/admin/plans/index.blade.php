<x-layouts.admin :title="__('Abonelik Planları')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="max-w-4xl space-y-4">
        @foreach ($plans as $p)
            <x-ui.card padding="p-4"><details><summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3"><span class="font-medium">{{ $p->name }} <span class="text-sm font-normal text-muted">· {{ $p->period->label() }} · {{ money($p->price) }}</span></span><x-ui.badge :tone="$p->is_active ? 'success' : 'neutral'">{{ $p->is_active ? __('Aktif') : __('Pasif') }}</x-ui.badge></summary>
                <div class="mt-4">@include('admin.plans._form', ['action' => route('admin.plans.update', $p), 'method' => 'PUT', 'p' => $p, 'courses' => $courses])
                    <form method="POST" action="{{ route('admin.plans.destroy', $p) }}" class="mt-3" onsubmit="return confirm('{{ __('Plan silinsin mi?') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button></form></div></details></x-ui.card>
        @endforeach
        <x-ui.card><h2 class="text-lg">{{ __('Yeni plan') }}</h2><div class="mt-3">@include('admin.plans._form', ['action' => route('admin.plans.store'), 'method' => 'POST', 'p' => null, 'courses' => $courses])</div></x-ui.card>
        <h2 class="pt-4 text-xl">{{ __('Aboneler') }}</h2>
        @forelse ($subscribers as $s)
            <x-ui.card padding="p-3" class="flex flex-wrap items-center justify-between gap-3 text-sm"><span>{{ $s->user->name }} · {{ $s->plan->name }} · {{ tr_date($s->ends_at) }}'e kadar</span>
                <form method="POST" action="{{ route('admin.plans.adjust', $s) }}" class="flex items-center gap-2">@csrf<input type="number" name="gun" value="30" min="1" class="h-9 w-20 rounded-md border border-line-strong px-2" aria-label="{{ __('Gün') }}"><x-ui.button type="submit" size="sm" variant="secondary">{{ __('Gün ekle') }}</x-ui.button><button name="islem" value="iptal" class="text-danger" onclick="return confirm('{{ __('Abonelik sonlandırılsın mı?') }}')">{{ __('Sonlandır') }}</button></form></x-ui.card>
        @empty<x-ui.empty :title="__('Henüz abone yok')" />@endforelse
    </div>
</x-layouts.admin>
