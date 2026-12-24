@php($tones = ['new' => 'accent', 'read' => 'neutral', 'replied' => 'success', 'archived' => 'neutral'])
@php($canDelete = auth()->user()->hasRole('yonetici'))
<x-layouts.admin :title="__('İletişim mesajları')" :subtitle="__(':n yeni mesaj', ['n' => $counts['new']])">
    @if ($canDelete)
        <x-slot:actions><x-ui.button :href="route('admin.newsletter.index')" variant="secondary" size="sm">{{ __('Bülten aboneleri (:n)', ['n' => $subscribers]) }}</x-ui.button></x-slot:actions>
    @endif
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    @include('admin.community._tabs', ['param' => 'durum', 'current' => $durum, 'counts' => $counts, 'tabs' => ['' => __('Gelen kutusu')] + \App\Enums\ContactStatus::options()])

    <form method="GET" class="mt-4 flex flex-wrap gap-2">
        @if ($durum !== '')<input type="hidden" name="durum" value="{{ $durum }}">@endif
        <div class="w-full sm:w-80"><x-ui.input name="q" type="search" :value="$q" :placeholder="__('Ad, e-posta, konu, mesaj')" aria-label="{{ __('Ara') }}" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Ara') }}</x-ui.button>
    </form>

    <div class="mt-5" x-data="{ selected: [], ids: @js($messages->pluck('id')->map(fn ($id) => (string) $id)->values()) }">
        @if ($messages->isNotEmpty())
            <form method="POST" action="{{ route('admin.messages.bulk') }}" class="mb-3 flex flex-wrap items-center gap-2 rounded-md border border-line bg-surface px-3 py-2"
                  x-on:submit="if (!selected.length) { $event.preventDefault(); return; } if ($refs.bulkAction.value === 'delete' && !confirm(@js(__('Seçili mesajlar silinsin mi?')))) $event.preventDefault()">
                @csrf
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-5 rounded border-line-strong text-brand" x-on:change="selected = $event.target.checked ? [...ids] : []" :checked="selected.length && selected.length === ids.length" aria-label="{{ __('Tümünü seç') }}"><span x-text="selected.length ? @js(__(':n seçili')).replace(':n', selected.length) : @js(__('Tümünü seç'))">{{ __('Tümünü seç') }}</span></label>
                <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <select name="action" x-ref="bulkAction" class="h-9 rounded-md border border-line-strong bg-surface px-2 text-sm" aria-label="{{ __('Toplu işlem') }}" required>
                    <option value="">{{ __('Toplu işlem…') }}</option>
                    <option value="read">{{ __('Okundu yap') }}</option>
                    <option value="archive">{{ __('Arşivle') }}</option>
                    @if ($canDelete)<option value="delete">{{ __('Sil') }}</option>@endif
                </select>
                <x-ui.button type="submit" size="sm" variant="secondary" x-bind:disabled="!selected.length">{{ __('Uygula') }}</x-ui.button>
            </form>
        @endif
        <div class="overflow-hidden rounded-lg border border-line bg-surface shadow-card">
            <ul class="divide-y divide-line">
                @forelse ($messages as $m)
                    <li class="flex items-start gap-3 px-4 py-3.5 sm:px-5">
                        <input type="checkbox" value="{{ $m->id }}" x-model="selected" class="mt-1 size-5 shrink-0 rounded border-line-strong text-brand" aria-label="{{ __('Seç: :n', ['n' => $m->name]) }}">
                        <a href="{{ route('admin.messages.show', $m) }}" class="min-w-0 flex-1 hover:opacity-90">
                            <span class="flex flex-wrap items-center gap-2">
                                <span @class(['truncate', 'font-semibold' => $m->status->value === 'new', 'font-medium' => $m->status->value !== 'new'])>{{ $m->name }}</span>
                                <x-ui.badge :tone="$tones[$m->status->value] ?? 'neutral'">{{ $m->status->label() }}</x-ui.badge>
                                <span class="ml-auto shrink-0 text-xs text-muted">{{ $m->created_at->format('d.m.Y H:i') }}</span>
                            </span>
                            <span class="block truncate text-sm">{{ $m->subject ?: __('(Konusuz)') }}</span>
                            <span class="block truncate text-sm text-muted">{{ str($m->message)->squish()->limit(140) }}</span>
                        </a>
                    </li>
                @empty
                    <li class="p-6"><x-ui.empty :title="__('Mesaj yok')" /></li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="mt-6">{{ $messages->links() }}</div>
</x-layouts.admin>
