{{-- Ay takvimi ızgarası. Üst öğede x-data="monthCalendar({...})" olmalı (resources/js/app.js). İşaretli günler seçilebilir. --}}
@props(['label' => __('Takvim')])
<div {{ $attributes->merge(['class' => 'rounded-lg border border-line bg-surface p-3 sm:p-4']) }} role="group" aria-label="{{ $label }}">
    <div class="flex items-center justify-between gap-2">
        <button type="button" x-on:click="shift(-1)" x-bind:disabled="!canShift(-1)" aria-label="{{ __('Önceki ay') }}"
                class="grid size-9 place-items-center rounded-md border border-line-strong text-lg leading-none hover:border-ink disabled:pointer-events-none disabled:opacity-40">‹</button>
        <p class="text-[0.95rem] font-semibold" x-text="title()" aria-live="polite"></p>
        <button type="button" x-on:click="shift(1)" x-bind:disabled="!canShift(1)" aria-label="{{ __('Sonraki ay') }}"
                class="grid size-9 place-items-center rounded-md border border-line-strong text-lg leading-none hover:border-ink disabled:pointer-events-none disabled:opacity-40">›</button>
    </div>
    <div class="mt-3 grid grid-cols-7 gap-1 text-center text-xs font-medium text-muted" aria-hidden="true">
        @foreach ([__('Pzt'), __('Sal'), __('Çar'), __('Per'), __('Cum'), __('Cmt'), __('Paz')] as $w)<span>{{ $w }}</span>@endforeach
    </div>
    <div class="mt-1 grid grid-cols-7 gap-1">
        <template x-for="c in cells()" :key="c.key">
            <div class="min-w-0">
                <template x-if="c.day">
                    <button type="button" aria-label="{{ __('Gün seç') }}" x-bind:aria-label="(labels && labels[c.key]) || c.key" x-on:click="pick(c.key)" x-bind:disabled="!c.marked" x-bind:aria-pressed="selected === c.key ? 'true' : 'false'"
                            x-bind:class="selected === c.key ? 'bg-brand text-white font-semibold' : (c.marked ? 'bg-brand-50 text-brand font-semibold hover:bg-brand-100' : 'text-muted')"
                            class="relative flex h-10 w-full items-center justify-center rounded-md text-sm tabular-nums disabled:cursor-default">
                        <span x-text="c.day"></span>
                        <span x-show="c.today" class="absolute bottom-1 left-1/2 size-1 -translate-x-1/2 rounded-full bg-current"></span>
                    </button>
                </template>
            </div>
        </template>
    </div>
    {{ $slot }}
</div>
