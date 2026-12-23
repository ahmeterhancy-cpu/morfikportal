@props(['name', 'checked' => false])
<div>
    <label class="flex items-start gap-3 text-sm leading-snug cursor-pointer">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))
            {{ $attributes->merge(['class' => 'mt-0.5 size-5 shrink-0 rounded border-line-strong text-brand focus:ring-brand/30']) }}>
        <span>{{ $slot }}</span>
    </label>
    @error($name)<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
</div>
