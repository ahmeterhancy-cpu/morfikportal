@props(['course'])
<div class="relative h-full">
@php($badge = $course->type !== \App\Enums\CourseType::Online)
<x-ui.card :href="$course->publicUrl()" padding="p-0" class="overflow-hidden h-full flex flex-col">
    <x-site.cover :course="$course" />
    <div class="flex flex-1 flex-col p-4">
        @if ($badge || $course->category)<p class="flex flex-wrap items-center gap-2 text-xs font-medium uppercase tracking-wide text-accent">@if ($badge)<x-ui.badge tone="brand" class="normal-case tracking-normal">{{ $course->kindLabel() }}</x-ui.badge>@endif @if ($course->category)<span>{{ $course->category->name }}</span>@endif</p>@endif
        <h3 class="mt-1 text-lg leading-snug">{{ $course->title }}</h3>
        @if ($course->summary)<p class="mt-2 line-clamp-2 text-sm text-muted">{{ $course->summary }}</p>@endif
        <div class="mt-auto flex items-center justify-between pt-4">
            <x-ui.price :amount="$course->price" :old="$course->compare_price" />
            @if ($course->rating ?? null)<span class="text-sm text-muted">★ {{ number_format($course->rating, 1, ',', '') }}</span>@endif
        </div>
    </div>
</x-ui.card>
<x-site.favorite-button :course="$course" class="absolute right-3 top-3" />
</div>
