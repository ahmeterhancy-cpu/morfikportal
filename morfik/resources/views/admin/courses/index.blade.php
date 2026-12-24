@php($isOnline = $type === 'online')
@php($base = $isOnline ? 'courses' : 'events')
@php($isTrash = $tab === 'cop')
@php($tabs = ['' => __('Tümü'), 'published' => __('Yayında'), 'draft' => __('Taslak'), 'archived' => __('Arşiv'), 'cop' => __('Çöp')])
@php($tones = ['published' => 'success', 'draft' => 'warning', 'archived' => 'neutral'])
@php($canCreate = auth()->user()->can('create', App\Models\Course::class))
<x-layouts.admin :title="$isOnline ? __('Kurslar') : __('Etkinlikler')">
    @if ($canCreate)
        <x-slot:actions>@if ($isOnline)<x-ui.button :href="route('admin.imports.create', 'kurslar')" variant="secondary" size="sm">{{ __('İçe aktar') }}</x-ui.button>@endif<x-ui.button :href="route('admin.'.$base.'.create')" size="sm">{{ $isOnline ? __('Yeni kurs') : __('Yeni etkinlik') }}</x-ui.button></x-slot:actions>
    @endif
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    {{-- Durum sekmeleri --}}
    <nav class="-mx-1 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Durum') }}">
        @foreach ($tabs as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['durum' => $key ?: null, 'page' => null]) }}" @if ($tab === $key) aria-current="page" @endif
               @class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>
                {{ $label }}<span class="rounded-sm bg-paper px-1.5 text-xs tabular-nums text-muted">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Tür süzgeci --}}
    <div class="mt-4 flex flex-wrap gap-1.5" role="group" aria-label="{{ __('Tür') }}">
        @foreach ($kinds as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['tur' => $key ?: null, 'page' => null]) }}" @if ($filters['tur'] === $key) aria-current="true" @endif
               @class(['inline-flex h-8 items-center rounded-md border px-3 text-sm', 'border-brand bg-brand-50 font-medium text-brand' => $filters['tur'] === $key, 'border-line bg-surface text-muted hover:border-line-strong hover:text-ink' => $filters['tur'] !== $key])>{{ $label }}</a>
        @endforeach
    </div>

    {{-- Arama ve sıralama --}}
    <form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
        @if ($tab !== '')<input type="hidden" name="durum" value="{{ $tab }}">@endif
        @if ($filters['tur'] !== '')<input type="hidden" name="tur" value="{{ $filters['tur'] }}">@endif
        <div class="w-56"><x-ui.input name="q" :value="$filters['q']" :placeholder="__('Başlıkta ara…')" aria-label="{{ __('Ara') }}" /></div>
        <div class="w-48"><x-ui.select name="sirala" :value="$filters['sirala']" :options="$sorts" aria-label="{{ __('Sırala') }}" onchange="this.form.submit()" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Uygula') }}</x-ui.button>
    </form>

    <div class="mt-5" x-data="{ selected: [], ids: @js($courses->pluck('id')->map(fn ($id) => (string) $id)->values()) , toggleAll(on) { this.selected = on ? [...this.ids] : [] } }">
        {{-- Toplu işlem --}}
        @if ($canBulk && $courses->isNotEmpty())
            <form method="POST" action="{{ route('admin.'.$base.'.bulk') }}" class="mb-3 flex flex-wrap items-center gap-2 rounded-md border border-line bg-surface px-3 py-2"
                  x-on:submit="if (!selected.length) { $event.preventDefault(); return; } if ($refs.action.value === 'trash' && !confirm(@js(__('Seçili kayıtlar çöpe taşınsın mı?')))) $event.preventDefault()">
                @csrf
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-5 rounded border-line-strong text-brand" x-on:change="toggleAll($event.target.checked)" :checked="selected.length && selected.length === ids.length" aria-label="{{ __('Tümünü seç') }}"><span x-text="selected.length ? @js(__(':n seçili')).replace(':n', selected.length) : @js(__('Tümünü seç'))">{{ __('Tümünü seç') }}</span></label>
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <select name="action" x-ref="action" class="h-9 rounded-md border border-line-strong bg-surface px-2 text-sm" aria-label="{{ __('Toplu işlem') }}" required>
                    <option value="">{{ __('Toplu işlem…') }}</option>
                    @foreach ($bulkOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <x-ui.button type="submit" size="sm" variant="secondary" x-bind:disabled="!selected.length">{{ __('Uygula') }}</x-ui.button>
            </form>
        @endif

        @if ($courses->isEmpty())
            <x-ui.empty :title="$isTrash ? __('Çöp boş.') : __('Kayıt yok.')" />
        @else
            {{-- Mobil: kart listesi --}}
            <ul class="space-y-3 md:hidden">
                @foreach ($courses as $course)
                    <li class="rounded-lg border border-line bg-surface p-3">
                        <div class="flex gap-3">
                            @if ($canBulk)<input type="checkbox" value="{{ $course->id }}" x-model="selected" class="mt-1 size-5 shrink-0 rounded border-line-strong text-brand" aria-label="{{ __('Seç: :t', ['t' => $course->title]) }}">@endif
                            @include('admin.courses._thumb', ['class' => 'w-20 rounded-md'])
                            <div class="min-w-0 flex-1">
                                @if ($isTrash)<p class="font-medium break-words">{{ $course->title }}</p>
                                @else<a href="{{ route('admin.'.$base.'.edit', $course) }}" class="font-medium break-words text-brand hover:underline">{{ $course->title }}</a>@endif
                                <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
                                    <x-ui.badge :tone="$tones[$course->status->value] ?? 'neutral'">{{ $course->status->label() }}</x-ui.badge>
                                    <x-ui.badge tone="brand">{{ $course->kindLabel() }}</x-ui.badge>
                                    @if ($course->isScheduled())<x-ui.badge tone="brand">{{ __('Planlı: :d', ['d' => $course->published_at->format('d.m.Y H:i')]) }}</x-ui.badge>@endif
                                    <x-ui.price :amount="$course->price" :old="$course->compare_price" />
                                    <span>{{ __(':n öğrenci', ['n' => $course->students_count]) }}</span>
                                </p>
                            </div>
                        </div>
                        @include('admin.courses._row-actions', ['compact' => true])
                    </li>
                @endforeach
            </ul>

            {{-- Masaüstü: tablo --}}
            <div class="hidden overflow-x-auto rounded-lg border border-line bg-surface md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-paper text-muted">
                        <tr>
                            @if ($canBulk)<th class="px-4 py-3"><span class="sr-only">{{ __('Seç') }}</span></th>@endif
                            <th class="px-4 py-3">{{ __('Başlık') }}</th>
                            <th class="px-4 py-3">{{ __('Kategori') }}</th>
                            <th class="px-4 py-3">{{ __('Fiyat') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Öğrenci') }}</th>
                            <th class="px-4 py-3 text-right">{{ $isOnline ? __('Ders') : __('Oturum') }}</th>
                            <th class="px-4 py-3">{{ __('Durum') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($courses as $course)
                            <tr class="border-b border-line last:border-0 hover:bg-brand-50/40">
                                @if ($canBulk)<td class="px-4 py-3"><input type="checkbox" value="{{ $course->id }}" x-model="selected" class="size-5 rounded border-line-strong text-brand" aria-label="{{ __('Seç: :t', ['t' => $course->title]) }}"></td>@endif
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @include('admin.courses._thumb', ['class' => 'w-16 rounded'])
                                        <div class="min-w-0">
                                            @if ($isTrash)<p class="font-medium">{{ $course->title }}</p>
                                            @else<a href="{{ route('admin.'.$base.'.edit', $course) }}" class="font-medium text-brand hover:underline">{{ $course->title }}</a>@endif
                                            <p class="text-xs text-muted"><span class="font-medium text-brand">{{ $course->kindLabel() }}</span> · {{ $course->instructorSummary() ?? __('Eğitmen atanmadı') }}@if ($isTrash) · {{ __('Silinme: :d', ['d' => $course->deleted_at->format('d.m.Y')]) }}@endif</p>
                                            @include('admin.courses._row-actions', ['compact' => false])
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ $course->category?->name }}</td>
                                <td class="px-4 py-3 whitespace-nowrap"><x-ui.price :amount="$course->price" :old="$course->compare_price" /></td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $course->students_count }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $isOnline ? $course->lessons_count : $course->sessions_count }}@if ($course->isHybrid())<span class="block text-xs text-muted">{{ __(':n oturum', ['n' => $course->sessions_count]) }}</span>@endif</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :tone="$tones[$course->status->value] ?? 'neutral'">{{ $course->status->label() }}</x-ui.badge>
                                    @if ($course->isScheduled())<p class="mt-1 text-xs text-muted">{{ __('Planlı: :d', ['d' => $course->published_at->format('d.m.Y H:i')]) }}</p>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-6">{{ $courses->links() }}</div>
</x-layouts.admin>
