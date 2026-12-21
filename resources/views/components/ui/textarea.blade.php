@props(['name', 'label' => null, 'rows' => 5])
@php($id = $attributes->get('id', \Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name)).'-'.substr(md5(uniqid('', true)), 0, 6)))
<div class="w-full">
    @if ($label)<x-ui.label for="{{ $id }}">{{ $label }}</x-ui.label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
        {{ $attributes->except('id')->merge(['class' => 'block w-full rounded-md border bg-surface px-3.5 py-2.5 text-base focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none '.($errors->has($name) ? 'border-danger' : 'border-line-strong')]) }}>{{ old($name, $slot) }}</textarea>
    @error($name)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
</div>
