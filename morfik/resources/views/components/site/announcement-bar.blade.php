{{-- Üst duyuru şeridi: geçerli ilk "şerit" duyurusu. Ziyaretçi kapatırsa (içerik değişene kadar) gizli kalır. --}}
@php($bar = \App\Models\Announcement::forRequest()->first(fn ($a) => $a->placement === \App\Enums\AnnouncementPlacement::Bar))
@if ($bar)
    <div x-data="{ open: true, k: @js($bar->dismissKey()) }" x-init="try { if (localStorage.getItem(k)) open = false } catch (e) {}" x-show="open"
         class="{{ $bar->tone->barClasses() }}" role="region" aria-label="{{ __('Duyuru') }}">
        <div class="container-page flex items-center gap-3 py-2.5 text-sm">
            <p class="min-w-0 flex-1">
                <span class="font-semibold">{{ $bar->title }}</span>@if ($bar->body)<span class="max-sm:hidden"> · {{ $bar->body }}</span>@endif
                @if ($bar->link_url)<a href="{{ site_link($bar->link_url) }}" class="ml-1 whitespace-nowrap font-medium underline underline-offset-2">{{ $bar->link_label ?: __('Ayrıntılar') }}</a>@endif
            </p>
            <button type="button" class="grid size-8 shrink-0 place-items-center rounded-md hover:bg-black/10" x-on:click="open = false; try { localStorage.setItem(k, '1') } catch (e) {}" aria-label="{{ __('Duyuruyu kapat') }}"><x-layouts.icon name="x" class="size-4" /></button>
        </div>
    </div>
@endif
