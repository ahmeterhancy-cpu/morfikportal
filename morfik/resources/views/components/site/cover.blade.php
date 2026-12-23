@props(['course', 'ratio' => 'aspect-[16/10]'])
@php($url = upload_url($course->cover_path))
<div {{ $attributes->merge(['class' => 'overflow-hidden bg-brand-50 '.$ratio]) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $course->title }}" loading="lazy" class="size-full object-cover">
    @else
        <div class="grid size-full place-items-center bg-gradient-to-br from-brand-50 to-brand-100 p-4 text-center">
            <span class="font-serif text-lg text-brand">{{ \Illuminate\Support\Str::limit($course->title, 40) }}</span>
        </div>
    @endif
</div>
