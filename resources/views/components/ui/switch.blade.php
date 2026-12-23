{{-- Açma/kapama anahtarı. Kapalıyken 0 gönderilsin diye gizli alanı kendisi ekler. --}}
@props(['name', 'checked' => false, 'description' => null])
<label class="flex cursor-pointer items-start justify-between gap-4 py-3">
    <span class="min-w-0">
        <span class="block text-sm font-medium text-ink">{{ $slot }}</span>
        @if ($description)<span class="mt-0.5 block text-sm text-muted">{{ $description }}</span>@endif
    </span>
    <span class="relative mt-0.5 inline-flex shrink-0">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" role="switch" @checked(old($name, $checked)) {{ $attributes->merge(['class' => 'peer sr-only']) }}>
        <span class="h-6 w-11 rounded-full bg-line-strong transition-colors peer-checked:bg-brand peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand" aria-hidden="true"></span>
        <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-5" aria-hidden="true"></span>
    </span>
</label>
