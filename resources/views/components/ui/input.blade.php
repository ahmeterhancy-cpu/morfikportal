@props(['name', 'label' => null, 'type' => 'text', 'hint' => null])
@php($id = $attributes->get('id', \Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name)).'-'.substr(md5(uniqid('', true)), 0, 6)))
<div class="w-full">
    @if ($label)<x-ui.label for="{{ $id }}">{{ $label }}</x-ui.label>@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        {{ $attributes->except('id')->merge(['class' => 'block w-full h-11 rounded-md border bg-surface px-3.5 text-base placeholder:text-muted/70 focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none '.($errors->has($name) ? 'border-danger' : 'border-line-strong')]) }}
        @if($type !== 'password') value="{{ old($name, $attributes->get('value')) }}" @endif>
    @if ($hint && ! $errors->has($name))<p class="mt-1.5 text-sm text-muted">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
</div>
