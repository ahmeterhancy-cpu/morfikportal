@props(['name', 'label' => null, 'type' => 'text', 'hint' => null])
@php($id = $attributes->get('id', \Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name)).'-'.substr(md5(uniqid('', true)), 0, 6)))
<div class="w-full">
    @if ($label)<x-ui.label for="{{ $id }}">{{ $label }}</x-ui.label>@endif
    @if ($type === 'password')
        <div class="relative" x-data="{ show: false }">
            <input id="{{ $id }}" name="{{ $name }}" :type="show ? 'text' : 'password'" type="password"
                {{ $attributes->except('id')->merge(['class' => 'block w-full h-12 rounded-md border bg-surface pl-3.5 pr-12 text-base placeholder:text-muted/70 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none '.($errors->has($name) ? 'border-danger' : 'border-line-strong')]) }}>
            <button type="button" class="absolute inset-y-0 right-0 grid w-12 place-items-center text-muted hover:text-ink" x-on:click="show = !show" aria-label="{{ __('Parolayı göster') }}" :aria-label="show ? '{{ __('Parolayı gizle') }}' : '{{ __('Parolayı göster') }}'" :aria-pressed="show">
                <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M1.5 10S4.5 4.5 10 4.5 18.5 10 18.5 10 15.5 15.5 10 15.5 1.5 10 1.5 10z"/><circle cx="10" cy="10" r="2.5"/><path x-show="show" d="M3 3l14 14" stroke-linecap="round"/></svg>
            </button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            {{ $attributes->except('id')->merge(['class' => 'block w-full h-12 rounded-md border bg-surface px-3.5 text-base placeholder:text-muted/70 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none '.($errors->has($name) ? 'border-danger' : 'border-line-strong')]) }}
            value="{{ old($name, $attributes->get('value')) }}">
    @endif
    @if ($hint && ! $errors->has($name))<p class="mt-1.5 text-sm text-muted">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
</div>
