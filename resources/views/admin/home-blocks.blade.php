@php($typeLabel = fn ($t) => \App\Http\Controllers\Admin\HomeBlockController::typeLabel($t))
@php($limited = \App\Http\Requests\Admin\Content\HomeBlockRequest::LIMITED)
@php($icons = collect(\App\Http\Requests\Admin\Content\HomeBlockRequest::ICONS)->mapWithKeys(fn ($i) => [$i => $i])->all())
@php($features = ['' => __('Her zaman'), 'certificates' => __('Sertifika açıkken'), 'appointments' => __('Danışmanlık açıkken'), 'event_capacity' => __('Kontenjan açıkken'), 'membership_page' => __('Üyelik açıkken'), 'shop' => __('Mağaza açıkken'), 'blog' => __('Blog açıkken')])
@php($dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone(config('app.timezone'))->format('Y-m-d\TH:i') : '')
<x-layouts.admin :title="__('Ana Sayfa & Duyurular')" :subtitle="__('Blokların sırası, görünürlüğü ve içeriği')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.announcements.index')" variant="secondary" size="sm">{{ __('Duyurular') }}@if ($announcementCount)<span class="rounded-sm bg-brand-50 px-1.5 text-xs text-brand">{{ $announcementCount }}</span>@endif</x-ui.button>
        <x-ui.button :href="url('/')" variant="secondary" size="sm" target="_blank">{{ __('Siteyi aç') }}</x-ui.button>
    </x-slot:actions>
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
        {{-- Blok listesi (sıra = ana sayfadaki sıra) --}}
        <ol class="space-y-1.5" aria-label="{{ __('Bloklar') }}">
            @foreach ($blocks as $b)
                @php($on = $block && $block->is($b))
                <li @class(['flex items-center gap-1 rounded-md border px-2 py-1.5', 'border-brand bg-brand-50' => $on, 'border-line bg-surface' => ! $on])>
                    <a href="{{ route('admin.home-blocks', ['blok' => $b->id]) }}" class="min-w-0 flex-1 px-1" @if ($on) aria-current="true" @endif>
                        <span @class(['block truncate text-sm', 'font-semibold text-brand' => $on, 'font-medium' => ! $on])>{{ $b->title ?: $typeLabel($b->type) }}</span>
                        <span class="flex items-center gap-1.5 text-xs text-muted"><span @class(['size-1.5 rounded-full', 'bg-success' => $b->is_active, 'bg-line-strong' => ! $b->is_active]) aria-hidden="true"></span>{{ $typeLabel($b->type) }} · {{ $b->is_active ? __('Açık') : __('Gizli') }}</span>
                    </a>
                    @foreach (['yukari' => ['arrow-up', __('Yukarı taşı')], 'asagi' => ['arrow-up', __('Aşağı taşı')]] as $dir => [$icon, $label])
                        <form method="POST" action="{{ route('admin.home-blocks.move', $b) }}">@csrf<input type="hidden" name="yon" value="{{ $dir }}">
                            <button type="submit" class="grid size-8 place-items-center rounded-md text-muted hover:bg-paper hover:text-ink disabled:opacity-30" aria-label="{{ $label }}: {{ $b->title ?: $typeLabel($b->type) }}" @disabled(($dir === 'yukari' && $loop->parent->first) || ($dir === 'asagi' && $loop->parent->last))><x-layouts.icon :name="$icon" :class="'size-4'.($dir === 'asagi' ? ' rotate-180' : '')" /></button>
                        </form>
                    @endforeach
                </li>
            @endforeach
        </ol>

        @if ($block)
            <div class="min-w-0 space-y-8">
                <x-admin.section :title="$block->title ?: $typeLabel($block->type)" :description="$typeLabel($block->type)" icon="layout">
                    <form method="POST" action="{{ route('admin.home-blocks.update', $block) }}" class="space-y-5">@csrf @method('PUT')
                        <div class="divide-y divide-line rounded-md border border-line px-4"><x-ui.switch name="is_active" :checked="$block->is_active">{{ __('Ana sayfada göster') }}</x-ui.switch></div>
                        <x-ui.input name="title" :label="__('Başlık')" :value="$block->title" maxlength="200" />

                        @if ($block->type === 'consulting')
                            <x-ui.textarea name="text" :label="__('Açıklama metni')" rows="3" maxlength="1000">{{ $block->settings['text'] ?? '' }}</x-ui.textarea>
                        @endif

                        @if (in_array($block->type, $limited, true))
                            <div class="max-w-40"><x-ui.input name="limit" type="number" min="1" max="24" :label="__('Gösterilecek adet')" :value="$block->settings['limit'] ?? 6" /></div>
                        @endif

                        @if (in_array($block->type, ['features', 'steps'], true))
                            @php($rows = collect($block->settings['items'] ?? [])->map(fn ($i) => ['icon' => $i['icon'] ?? 'book', 'title' => $i['title'] ?? '', 'text' => $i['text'] ?? '', 'feature' => $i['feature'] ?? ''])->values())
                            <div x-data="{ items: @js($rows), add() { if (this.items.length < 12) this.items.push({ icon: 'book', title: '', text: '', feature: '' }) }, up(i) { if (i > 0) this.items.splice(i - 1, 0, this.items.splice(i, 1)[0]) } }">
                                <p class="mb-2 text-sm font-medium">{{ $block->type === 'steps' ? __('Adımlar') : __('Kartlar') }}</p>
                                <input type="hidden" name="items_present" value="1">
                                <ol class="space-y-3">
                                    <template x-for="(item, i) in items" :key="i">
                                        <li class="rounded-md border border-line bg-paper/60 p-3">
                                            <div class="grid gap-3 sm:grid-cols-[auto_1fr]">
                                                @if ($block->type === 'features')
                                                    <label class="block text-sm"><span class="sr-only">{{ __('Simge') }}</span>
                                                        <select x-bind:name="`items[${i}][icon]`" x-model="item.icon" class="h-11 w-full rounded-md border border-line-strong bg-surface px-2 text-sm sm:w-32" aria-label="{{ __('Simge') }}">
                                                            @foreach ($icons as $ic)<option value="{{ $ic }}">{{ $ic }}</option>@endforeach
                                                        </select>
                                                    </label>
                                                @else
                                                    <span class="grid size-11 place-items-center rounded-md bg-brand-50 font-semibold text-brand" x-text="i + 1"></span>
                                                @endif
                                                <input type="text" x-bind:name="`items[${i}][title]`" x-model="item.title" maxlength="120" class="h-11 w-full rounded-md border border-line-strong bg-surface px-3" placeholder="{{ __('Başlık') }}" aria-label="{{ __('Başlık') }}">
                                            </div>
                                            <textarea x-bind:name="`items[${i}][text]`" x-model="item.text" rows="2" maxlength="400" class="mt-3 block w-full rounded-md border border-line-strong bg-surface px-3 py-2" placeholder="{{ __('Kısa açıklama') }}" aria-label="{{ __('Açıklama') }}"></textarea>
                                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                                @if ($block->type === 'features')
                                                    <select x-bind:name="`items[${i}][feature]`" x-model="item.feature" class="h-9 rounded-md border border-line-strong bg-surface px-2 text-sm" aria-label="{{ __('Görünürlük') }}">
                                                        @foreach ($features as $fk => $fl)<option value="{{ $fk }}">{{ $fl }}</option>@endforeach
                                                    </select>
                                                @endif
                                                <span class="flex-1"></span>
                                                <button type="button" class="h-9 rounded-md px-2 text-sm text-muted hover:bg-surface hover:text-ink" x-on:click="up(i)" x-bind:disabled="i === 0">↑ {{ __('Yukarı') }}</button>
                                                <button type="button" class="h-9 rounded-md px-2 text-sm text-danger hover:bg-danger-50" x-on:click="items.splice(i, 1)">{{ __('Kaldır') }}</button>
                                            </div>
                                        </li>
                                    </template>
                                </ol>
                                <x-ui.button type="button" variant="secondary" size="sm" class="mt-3" x-on:click="add()">+ {{ __('Madde ekle') }}</x-ui.button>
                            </div>
                        @endif

                        <details class="rounded-md border border-line px-4 py-3">
                            <summary class="cursor-pointer text-sm text-muted">{{ __('Gelişmiş: ayarlar (JSON)') }}</summary>
                            <div class="mt-3"><x-ui.textarea name="settings" :label="__('Doldurursanız ayarların tamamı bununla değişir')" rows="6" class="font-mono text-sm" placeholder="{{ json_encode($block->settings ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"></x-ui.textarea></div>
                        </details>

                        <x-ui.button type="submit">{{ __('Bloğu kaydet') }}</x-ui.button>
                    </form>
                </x-admin.section>

                @if ($block->type === 'hero')
                    <x-admin.section id="slaytlar" :title="__('Slaytlar')" :description="__(':n / :m', ['n' => count($slides), 'm' => \App\Services\Content\HeroSlides::MAX])" icon="layers">
                        <form method="POST" action="{{ route('admin.home-slides.settings') }}" class="mb-5 flex flex-wrap items-end gap-3 border-b border-line pb-5">@csrf @method('PUT')
                            <div class="w-44"><x-ui.input name="interval" type="number" min="0" max="30" :label="__('Geçiş süresi (sn, 0 = elle)')" :value="$block->settings['interval'] ?? 6" /></div>
                            <x-ui.button type="submit" variant="secondary">{{ __('Kaydet') }}</x-ui.button>
                        </form>

                        @if (empty($slides))
                            <x-ui.empty :title="__('Henüz slayt yok')" :text="__('Slayt yokken blok başlığı tek slayt olarak gösterilir.')" />
                        @endif
                        <ol class="space-y-3">
                            @foreach ($slides as $slide)
                                @php($state = \App\Services\Content\HeroSlides::state($slide))
                                <li class="rounded-md border border-line">
                                    <details>
                                        <summary class="flex cursor-pointer items-center gap-3 p-3">
                                            <span class="h-12 w-20 shrink-0 overflow-hidden rounded bg-brand-50">@if (! empty($slide['image']))<img src="{{ upload_url($slide['image']) }}" alt="" class="size-full object-cover">@endif</span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate font-medium">{{ $slide['title'] ?? '' }}</span>
                                                <span class="block truncate text-xs text-muted">{{ $slide['eyebrow'] ?? '' }}@if (! empty($slide['starts_at']) || ! empty($slide['ends_at'])) · {{ ! empty($slide['starts_at']) ? \Illuminate\Support\Carbon::parse($slide['starts_at'])->format('d.m.Y') : '…' }} – {{ ! empty($slide['ends_at']) ? \Illuminate\Support\Carbon::parse($slide['ends_at'])->format('d.m.Y') : '…' }}@endif</span>
                                            </span>
                                            <x-ui.badge :tone="$state === __('Yayında') ? 'success' : ($state === __('Planlı') ? 'brand' : 'neutral')">{{ $state }}</x-ui.badge>
                                        </summary>
                                        <div class="border-t border-line p-4">
                                            @include('admin.content._slide-form', ['slide' => $slide, 'action' => route('admin.home-slides.update', $slide['id']), 'method' => 'PUT'])
                                            <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                                                @foreach (['yukari' => '↑ '.__('Yukarı'), 'asagi' => '↓ '.__('Aşağı')] as $dir => $label)
                                                    <form method="POST" action="{{ route('admin.home-slides.move', $slide['id']) }}">@csrf<input type="hidden" name="yon" value="{{ $dir }}"><x-ui.button type="submit" variant="secondary" size="sm">{{ $label }}</x-ui.button></form>
                                                @endforeach
                                                <form method="POST" action="{{ route('admin.home-slides.destroy', $slide['id']) }}" onsubmit="return confirm(this.dataset.c)" data-c="{{ __('Slayt silinsin mi?') }}" class="ml-auto">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button></form>
                                            </div>
                                        </div>
                                    </details>
                                </li>
                            @endforeach
                        </ol>

                        @if (count($slides) < \App\Services\Content\HeroSlides::MAX)
                            <details class="mt-4 rounded-md border border-dashed border-line-strong" @if ($errors->any() && old('_slide') === 'new') open @endif>
                                <summary class="cursor-pointer p-3 text-sm font-medium text-brand">+ {{ __('Yeni slayt') }}</summary>
                                <div class="border-t border-line p-4">@include('admin.content._slide-form', ['slide' => ['active' => true], 'action' => route('admin.home-slides.store'), 'method' => 'POST'])</div>
                            </details>
                        @endif
                    </x-admin.section>
                @endif
            </div>
        @endif
    </div>
</x-layouts.admin>
