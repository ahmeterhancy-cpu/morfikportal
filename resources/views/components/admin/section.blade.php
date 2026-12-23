{{-- Yönetim formlarında bölüm: üstte başlık, altında alanların kartı. --}}
@props(['title', 'description' => null, 'icon' => null, 'id' => null])
<section @if ($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'scroll-mt-28 [&+&]:mt-8']) }}>
    <div class="mb-3 flex items-center gap-2.5">
        @if ($icon)<span class="grid size-7 shrink-0 place-items-center rounded-md bg-brand-50 text-brand"><x-layouts.icon :name="$icon" class="size-4" /></span>@endif
        <h2 class="text-base font-semibold">{{ $title }}</h2>
        @if ($description)<p class="text-sm text-muted">· {{ $description }}</p>@endif
    </div>
    <div class="min-w-0 rounded-lg border border-line bg-surface p-5 shadow-card sm:p-6">{{ $slot }}</div>
</section>
