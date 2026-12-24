{{-- Ana sayfa duyuru penceresi: geçerli ilk "pencere" duyurusu; kapatınca (içerik değişene kadar) gösterilmez. Açılış animasyonu bitince açılır. --}}
@php($popup = \App\Models\Announcement::forRequest()->first(fn ($a) => $a->placement === \App\Enums\AnnouncementPlacement::Popup))
@if ($popup)
    <div x-data="{ open: false, k: @js($popup->dismissKey()), close() { this.open = false; try { localStorage.setItem(this.k, '1') } catch (e) {} } }"
         x-init="let seen = false; try { seen = !!localStorage.getItem(k) } catch (e) {}
                 const wait = () => { const i = document.getElementById('mp-intro'); if (i && !i.hidden) return setTimeout(wait, 400); open = !seen };
                 if (!seen) setTimeout(wait, 700)" x-show="open" x-cloak
         x-on:keydown.escape.window="close()" class="fixed inset-0 z-[60] grid place-items-center bg-ink/50 p-4" x-on:click.self="close()">
        <div role="dialog" aria-modal="true" aria-labelledby="duyuru-baslik" class="relative w-full max-w-md overflow-hidden rounded-lg bg-surface shadow-pop" x-trap.noscroll="open">
            @if ($popup->image_path)<img src="{{ upload_url($popup->image_path) }}" alt="" class="aspect-[16/9] w-full object-cover">@endif
            <div class="p-6">
                <p id="duyuru-baslik" class="text-xl font-semibold text-ink">{{ $popup->title }}</p>
                @if ($popup->body)<p class="mt-2 whitespace-pre-line text-muted">{{ $popup->body }}</p>@endif
                <div class="mt-6 flex flex-wrap gap-3">
                    @if ($popup->link_url)<x-ui.button :href="site_link($popup->link_url)" x-on:click="close()">{{ $popup->link_label ?: __('Ayrıntılar') }}</x-ui.button>@endif
                    <x-ui.button type="button" variant="secondary" x-on:click="close()">{{ __('Kapat') }}</x-ui.button>
                </div>
            </div>
            <button type="button" class="absolute right-3 top-3 grid size-9 place-items-center rounded-md bg-surface/90 text-ink hover:bg-paper" x-on:click="close()" aria-label="{{ __('Pencereyi kapat') }}"><x-layouts.icon name="x" class="size-5" /></button>
        </div>
    </div>
@endif
