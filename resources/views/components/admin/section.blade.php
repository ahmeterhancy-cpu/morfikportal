{{-- Yönetim formlarında bölüm: solda başlık ve açıklama, sağda alanlar (mobilde alt alta). --}}
@props(['title', 'description' => null, 'icon' => null, 'id' => null])
<section @if ($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'scroll-mt-24 grid gap-x-8 gap-y-4 border-b border-line py-8 first:pt-0 last:border-0 lg:grid-cols-[15rem_minmax(0,1fr)]']) }}>
    <div>
        <div class="flex items-center gap-2.5">
            @if ($icon)<span class="grid size-8 shrink-0 place-items-center rounded-md bg-brand-50 text-brand"><x-layouts.icon :name="$icon" class="size-[18px]" /></span>@endif
            <h2 class="text-base font-semibold">{{ $title }}</h2>
        </div>
        @if ($description)<p class="mt-2 text-sm leading-relaxed text-muted">{{ $description }}</p>@endif
    </div>
    <div class="min-w-0 rounded-lg border border-line bg-surface p-5 shadow-card sm:p-6">{{ $slot }}</div>
</section>
