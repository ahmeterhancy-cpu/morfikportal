@props(['type', 'id', 'label' => null, 'variant' => 'primary', 'size' => 'md', 'disabled' => false])
<form method="POST" action="{{ url('/sepet/ekle') }}" {{ $attributes }}>
    @csrf
    <input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $id }}">
    <x-ui.button type="submit" :variant="$variant" :size="$size" class="w-full" :disabled="$disabled">{{ $label ?? __('Sepete ekle') }}</x-ui.button>
</form>
