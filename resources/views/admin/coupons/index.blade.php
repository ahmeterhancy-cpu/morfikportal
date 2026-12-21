<x-layouts.admin :title="__('Kuponlar')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="max-w-4xl space-y-4">
        @foreach ($coupons as $c)
            <x-ui.card padding="p-4"><details><summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3"><span class="font-mono font-medium">{{ $c->code }} <span class="font-sans text-sm font-normal text-muted">· {{ $c->type === \App\Enums\CouponType::Percent ? '%'.$c->value : money($c->value) }} · {{ $c->scope->label() }} · {{ $c->used_count }}{{ $c->max_uses ? '/'.$c->max_uses : '' }} {{ __('kullanım') }}</span></span><x-ui.badge :tone="$c->is_active ? 'success' : 'neutral'">{{ $c->is_active ? __('Aktif') : __('Pasif') }}</x-ui.badge></summary>
                <div class="mt-4">@include('admin.coupons._form', ['action' => route('admin.coupons.update', $c), 'method' => 'PUT', 'c' => $c])
                    <form method="POST" action="{{ route('admin.coupons.destroy', $c) }}" class="mt-3" onsubmit="return confirm('{{ __('Kupon silinsin mi? Kullanılmışsa pasife alınır.') }}')">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button></form></div></details></x-ui.card>
        @endforeach
        <x-ui.card><h2 class="text-lg">{{ __('Yeni kupon') }}</h2><div class="mt-3">@include('admin.coupons._form', ['action' => route('admin.coupons.store'), 'method' => 'POST', 'c' => null])</div></x-ui.card>
    </div>
</x-layouts.admin>
