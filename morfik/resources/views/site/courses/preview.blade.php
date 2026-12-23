<x-layouts.site :title="$lesson->title">
    <div class="container-page max-w-4xl py-10">
        <x-ui.breadcrumb :items="[__('Eğitimler') => url('/egitimler'), $course->title => url('/egitimler/'.$course->slug), __('Önizleme') => null]" />
        <h1 class="mt-4 text-2xl md:text-3xl">{{ $lesson->title }}</h1>
        <div class="mt-5 aspect-video overflow-hidden rounded-lg bg-ink">@if ($embed)<iframe src="{{ $embed }}" class="size-full" allowfullscreen loading="lazy" title="{{ $lesson->title }}"></iframe>@else<div class="grid size-full place-items-center text-sm text-white/80">{{ __('Video henüz tanımlanmadı.') }}</div>@endif</div>
        <x-ui.button :href="url('/egitimler/'.$course->slug)" class="mt-6">{{ __('Eğitimin tamamını incele') }}</x-ui.button>
    </div>
</x-layouts.site>
