<x-layouts.admin :title="__('Hesap kapatma talepleri')" :subtitle="__('KVKK: onaylanan hesapta kişisel veriler silinir, sipariş kayıtları saklanır')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <x-admin.section :title="__('Bekleyen talepler')" icon="shield" :description="__(':n talep', ['n' => $pending->count()])">
        <ul class="divide-y divide-line">
            @forelse ($pending as $u)
                <li class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="font-medium">@if ($u->hasRole('ogrenci'))<a href="{{ route('admin.students.show', $u) }}" class="text-brand hover:underline">{{ $u->name }}</a>@else{{ $u->name }}@endif
                            @if ($r = $u->roles->first())<x-ui.badge>{{ \App\Enums\Role::tryFrom($r->name)?->label() ?? $r->name }}</x-ui.badge>@endif</p>
                        <p class="break-all text-sm text-muted">{{ $u->email }} · {{ __('Talep') }} {{ $u->deletion_requested_at->format('d.m.Y H:i') }} · {{ __(':o sipariş, :e eğitim', ['o' => $u->orders_count, 'e' => $u->enrollments_count]) }}</p>
                        @if ($u->deletion_reason)<p class="mt-1 whitespace-pre-line break-words text-sm">“{{ $u->deletion_reason }}”</p>@endif
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <form method="POST" action="{{ route('admin.deletions.approve', $u->id) }}" onsubmit="return confirm(@js(__('Kişisel veriler kalıcı olarak silinecek ve hesap kapanacak. Bu işlem geri alınamaz. Onaylıyor musunuz?')))">@csrf<x-ui.button type="submit" size="sm" variant="danger">{{ __('Onayla ve kapat') }}</x-ui.button></form>
                        <form method="POST" action="{{ route('admin.deletions.reject', $u->id) }}">@csrf<x-ui.button type="submit" size="sm" variant="secondary">{{ __('Reddet') }}</x-ui.button></form>
                    </div>
                </li>
            @empty
                <li class="text-sm text-muted">{{ __('Bekleyen talep yok.') }}</li>
            @endforelse
        </ul>
    </x-admin.section>

    <x-admin.section :title="__('Kapatılan hesaplar')" icon="check" :description="__('son 30')">
        <ul class="space-y-1.5 text-sm">
            @forelse ($done as $u)
                <li class="flex justify-between gap-3"><span>{{ $u->name }}</span><span class="text-muted">{{ $u->anonymized_at->format('d.m.Y H:i') }}</span></li>
            @empty
                <li class="text-muted">{{ __('Henüz kapatılan hesap yok.') }}</li>
            @endforelse
        </ul>
    </x-admin.section>
</x-layouts.admin>
