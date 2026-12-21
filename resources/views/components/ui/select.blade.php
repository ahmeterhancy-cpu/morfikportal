@props(['name', 'label' => null, 'options' => [], 'placeholder' => null])
@php($id = $attributes->get('id', \Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name)).'-'.substr(md5(uniqid('', true)), 0, 6)))
<div class="w-full">
    @if ($label)<x-ui.label for="{{ $id }}">{{ $label }}</x-ui.label>@endif
    <select id="{{ $id }}" name="{{ $name }}"
        {{ $attributes->except('id')->merge(['class' => 'block w-full h-11 rounded-md border bg-surface px-3 text-base focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none '.($errors->has($name) ? 'border-danger' : 'border-line-strong')]) }}>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) old($name, $attributes->get('value')) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
</div>
