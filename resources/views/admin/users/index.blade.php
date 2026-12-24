@php($tones = ['yonetici' => 'accent', 'asistan' => 'warning', 'egitmen' => 'success', 'ogrenci' => 'neutral'])
<x-layouts.admin :title="__('Kullanıcılar')" >
    <x-slot:actions><x-ui.button :href="route('admin.imports.create', 'kullanicilar')" variant="secondary" size="sm">{{ __('İçe aktar') }}</x-ui.button><x-ui.button :href="route('admin.users.create')" size="sm">+ {{ __('Yeni kullanıcı') }}</x-ui.button></x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif

    <nav aria-label="{{ __('Rol filtresi') }}" class="mb-4 flex gap-1 overflow-x-auto [scrollbar-width:none]">
        <a href="{{ request()->fullUrlWithQuery(['rol' => null, 'page' => null]) }}" @class(['inline-flex h-9 shrink-0 items-center gap-2 rounded-md px-3 text-sm', 'bg-surface font-semibold text-ink shadow-card' => ! $role, 'text-muted hover:text-ink' => $role])>{{ __('Tümü') }} <span class="tabular-nums text-muted">{{ $total }}</span></a>
        @foreach (\App\Enums\Role::cases() as $r)
            <a href="{{ request()->fullUrlWithQuery(['rol' => $r->value, 'page' => null]) }}" @class(['inline-flex h-9 shrink-0 items-center gap-2 rounded-md px-3 text-sm', 'bg-surface font-semibold text-ink shadow-card' => $role === $r, 'text-muted hover:text-ink' => $role !== $r])>{{ $r->label() }} <span class="tabular-nums text-muted">{{ $counts[$r->value] }}</span></a>
        @endforeach
    </nav>

    <form method="GET" class="mb-6 flex flex-wrap gap-2">
        @if ($role)<input type="hidden" name="rol" value="{{ $role->value }}">@endif
        <div class="w-full sm:w-80"><x-ui.input name="q" type="search" :value="$q" :placeholder="__('Ad, e-posta, telefon')" aria-label="{{ __('Ara') }}" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Ara') }}</x-ui.button>
    </form>

    <div class="overflow-hidden rounded-lg border border-line bg-surface shadow-card">
        <ul class="divide-y divide-line">
            @forelse ($users as $u)
                @php($r = $u->roles->first()?->name)
                <li>
                    <a href="{{ route('admin.users.edit', $u) }}" class="flex items-center gap-3 px-5 py-4 hover:bg-paper/70">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-paper text-sm font-semibold text-muted" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="truncate font-medium text-brand">{{ $u->name }}</span>
                                @if ($r)<x-ui.badge :tone="$tones[$r] ?? 'neutral'">{{ \App\Enums\Role::tryFrom($r)?->label() ?? $r }}</x-ui.badge>@else<x-ui.badge tone="neutral">{{ __('Rolsüz') }}</x-ui.badge>@endif
                                @if ($u->is(auth()->user()))<span class="text-xs text-muted">({{ __('siz') }})</span>@endif
                            </span>
                            <span class="block truncate text-sm text-muted">{{ $u->email }}@if ($u->phone) · {{ $u->phone }}@endif · {{ __('Kayıt') }} {{ tr_date($u->created_at) }}@unless ($u->hasVerifiedEmail()) · <span class="text-warning">{{ __('e-posta doğrulanmadı') }}</span>@endunless</span>
                        </span>
                        <span class="hidden shrink-0 text-sm text-muted sm:inline">{{ __('Düzenle') }}</span>
                        <svg class="size-4 shrink-0 text-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m8 5 5 5-5 5"/></svg>
                    </a>
                </li>
            @empty
                <li class="p-6"><x-ui.empty :title="__('Kullanıcı bulunamadı')" /></li>
            @endforelse
        </ul>
    </div>
    <div class="mt-6">{{ $users->links() }}</div>
</x-layouts.admin>
