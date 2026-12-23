<x-layouts.admin :title="__('Eğitmenler')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
    <div class="mb-4 flex items-center justify-between gap-3">
        <p class="text-sm text-muted">{{ __('Eğitmenler kendi panellerinden yalnız kendi kurslarını ve profillerini yönetir. Profil, siz yayınlayınca Eğitmenler sayfasında görünür.') }}</p>
        <x-ui.button :href="route('admin.instructors.create')" size="sm">{{ __('Eğitmen ekle') }}</x-ui.button>
    </div>
    <div class="max-w-5xl space-y-3">
        @forelse ($instructors as $u)
            @php($p = $u->instructorProfile)
            <x-ui.card padding="p-4"><div class="flex flex-wrap items-center gap-4">
                @if ($p)<x-site.avatar :profile="$p" class="size-14 shrink-0 rounded-full" />@else<span class="grid size-14 shrink-0 place-items-center rounded-full bg-brand-50 text-brand">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>@endif
                <div class="min-w-0 flex-1">
                    <p class="font-medium">{{ $u->name }} <span class="text-sm font-normal text-muted">· {{ $u->email }}</span></p>
                    <p class="text-sm text-muted">{{ $p?->headline ?: __('Profil doldurulmamış') }} · {{ __(':n kurs/etkinlik', ['n' => $u->courses_count]) }}</p>
                </div>
                @if ($p?->is_public)<x-ui.badge tone="success">{{ __('Yayında') }}</x-ui.badge>@else<x-ui.badge>{{ __('Gizli') }}</x-ui.badge>@endif
                @if ($p?->is_featured)<x-ui.badge tone="accent">{{ __('Öne çıkan') }}</x-ui.badge>@endif
                @if ($p)<x-ui.button :href="route('admin.instructors.edit', $p)" variant="secondary" size="sm">{{ __('Düzenle') }}</x-ui.button>@endif
            </div></x-ui.card>
        @empty
            <x-ui.empty :title="__('Henüz eğitmen yok')" />
        @endforelse
    </div>
</x-layouts.admin>
