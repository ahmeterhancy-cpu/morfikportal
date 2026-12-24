@php($tones = [__('Yayında') => 'success', __('Planlı') => 'brand', __('Süresi doldu') => 'neutral', __('Kapalı') => 'neutral'])
<x-layouts.admin :title="__('Duyurular')" :subtitle="__('Üst şerit tüm sayfalarda, pencere yalnız ana sayfada görünür')">
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="max-w-4xl space-y-3">
        @forelse ($announcements as $a)
            @php($state = $a->stateLabel())
            <div class="rounded-lg border border-line bg-surface shadow-card">
                <details>
                    <summary class="flex cursor-pointer flex-wrap items-center gap-3 p-4">
                        <span class="grid size-9 shrink-0 place-items-center rounded-md bg-brand-50 text-brand"><x-layouts.icon :name="$a->placement === \App\Enums\AnnouncementPlacement::Popup ? 'layout' : 'menu'" class="size-4" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium">{{ $a->title }}</span>
                            <span class="block text-xs text-muted">{{ $a->placement->label() }}@if ($a->starts_at || $a->ends_at) · {{ $a->starts_at?->format('d.m.Y H:i') ?? '…' }} – {{ $a->ends_at?->format('d.m.Y H:i') ?? '…' }}@endif</span>
                        </span>
                        <x-ui.badge :tone="$tones[$state] ?? 'neutral'">{{ $state }}</x-ui.badge>
                    </summary>
                    <div class="border-t border-line p-4">
                        @include('admin.content._announcement-form', ['a' => $a, 'action' => route('admin.announcements.update', $a)])
                        <form method="POST" action="{{ route('admin.announcements.destroy', $a) }}" class="mt-4 border-t border-line pt-4" onsubmit="return confirm(this.dataset.c)" data-c="{{ __('Duyuru silinsin mi?') }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" size="sm">{{ __('Sil') }}</x-ui.button></form>
                    </div>
                </details>
            </div>
        @empty
            <x-ui.empty :title="__('Henüz duyuru yok')" />
        @endforelse

        <x-admin.section :title="__('Yeni duyuru')" icon="plus" class="!mt-8">
            @include('admin.content._announcement-form', ['a' => new \App\Models\Announcement, 'action' => route('admin.announcements.store')])
        </x-admin.section>
    </div>
</x-layouts.admin>
