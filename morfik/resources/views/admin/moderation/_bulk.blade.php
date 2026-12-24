{{-- Toplu işlem çubuğu: üst öğede x-data="{ selected: [], ids: [...] }" olmalı --}}
<form method="POST" action="{{ $action }}" class="mb-3 flex flex-wrap items-center gap-2 rounded-md border border-line bg-surface px-3 py-2"
      x-on:submit="if (!selected.length) { $event.preventDefault(); return; } if ($refs.bulkAction.value === 'delete' && !confirm(@js(__('Seçili kayıtlar silinsin mi?')))) $event.preventDefault()">
    @csrf
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-5 rounded border-line-strong text-brand" x-on:change="selected = $event.target.checked ? [...ids] : []" :checked="selected.length && selected.length === ids.length" aria-label="{{ __('Tümünü seç') }}"><span x-text="selected.length ? @js(__(':n seçili')).replace(':n', selected.length) : @js(__('Tümünü seç'))">{{ __('Tümünü seç') }}</span></label>
    <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
    <select name="action" x-ref="bulkAction" class="h-9 rounded-md border border-line-strong bg-surface px-2 text-sm" aria-label="{{ __('Toplu işlem') }}" required>
        <option value="">{{ __('Toplu işlem…') }}</option>
        <option value="approve">{{ __('Onayla / yayınla') }}</option>
        <option value="reject">{{ __('Reddet') }}</option>
        @if ($canDelete)<option value="delete">{{ __('Sil') }}</option>@endif
    </select>
    <x-ui.button type="submit" size="sm" variant="secondary" x-bind:disabled="!selected.length">{{ __('Uygula') }}</x-ui.button>
</form>
