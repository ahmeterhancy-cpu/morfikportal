<div class="{{ $class ?? '' }} flex flex-wrap items-center gap-3 text-xs">
    <form method="POST" action="{{ route('admin.coupons.toggle', $c) }}">@csrf<button type="submit" class="font-medium text-brand underline">{{ $c->is_active ? __('Pasife al') : __('Etkinleştir') }}</button></form>
    <form method="POST" action="{{ route('admin.coupons.duplicate', $c) }}">@csrf<button type="submit" class="text-muted underline hover:text-ink">{{ __('Kopyala') }}</button></form>
</div>
