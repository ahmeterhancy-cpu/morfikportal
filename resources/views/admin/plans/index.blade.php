<x-layouts.admin :title="__('Abonelik Planları')" :subtitle="__('Planlar, aboneler ve üyelik cirosu')">
    <x-slot:actions>
        <x-ui.button :href="route('admin.plans.subscribers')" variant="secondary" size="sm">{{ __('Aboneler') }}</x-ui.button>
        <x-ui.button :href="route('admin.plans.create')" size="sm">{{ __('Yeni plan') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat icon="users" :label="__('Aktif abone')" :value="$stats['active']" :href="route('admin.plans.subscribers')" />
        <x-admin.stat icon="clock" :label="__('7 gün içinde bitiyor')" :value="$stats['ending']" :href="route('admin.plans.subscribers', ['durum' => 'bitiyor'])" :tone="$stats['ending'] ? 'warning' : 'brand'" />
        <x-admin.stat icon="repeat" :label="__('Yenilenmeyecek')" :value="$stats['not_renewing']" :href="route('admin.plans.subscribers', ['durum' => 'yenilenmeyecek'])" />
        <x-admin.stat icon="wallet" :label="__('Son 30 gün abonelik cirosu')" :value="money($stats['revenue30'])" tone="success" />
    </div>

    <h2 class="mt-8 mb-3 text-base font-semibold">{{ __('Planlar') }}</h2>
    @if ($plans->isEmpty())
        <x-ui.empty :title="__('Henüz plan yok')"><x-ui.button :href="route('admin.plans.create')" size="sm">{{ __('Yeni plan') }}</x-ui.button></x-ui.empty>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($plans as $p)
                @php($r = $revenue[$p->id] ?? null)
                <article class="flex min-w-0 flex-col rounded-lg border border-line bg-surface p-5 shadow-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0"><h3 class="break-words text-base font-semibold">{{ $p->name }}</h3><p class="text-sm text-muted">{{ $p->period->label() }} · {{ money($p->price) }}</p></div>
                        <x-ui.badge :tone="$p->is_active ? 'success' : 'neutral'">{{ $p->is_active ? __('Satışta') : __('Pasif') }}</x-ui.badge>
                    </div>
                    <dl class="mt-4 grid grid-cols-3 gap-2 text-center text-sm">
                        <div class="rounded-md bg-paper p-2"><dt class="text-xs text-muted">{{ __('Aktif') }}</dt><dd class="font-semibold tabular-nums">{{ $p->active_count }}</dd></div>
                        <div class="rounded-md bg-paper p-2"><dt class="text-xs text-muted">{{ __('Bitiyor') }}</dt><dd class="font-semibold tabular-nums">{{ $p->ending_count }}</dd></div>
                        <div class="rounded-md bg-paper p-2"><dt class="text-xs text-muted">{{ __('Satış') }}</dt><dd class="font-semibold tabular-nums">{{ $r?->c ?? 0 }}</dd></div>
                    </dl>
                    <ul class="mt-4 flex-1 space-y-1 text-sm">
                        @foreach (array_slice($p->features ?? [], 0, 4) as $feature)<li class="flex gap-2"><x-layouts.icon name="check" class="mt-0.5 size-4 shrink-0 text-success" /><span class="min-w-0 break-words">{{ $feature }}</span></li>@endforeach
                        @if ($p->member_discount)<li class="text-muted">{{ __('Üye indirimi %:p', ['p' => $p->member_discount]) }}</li>@endif
                        <li class="text-muted">{{ $p->includes_all_courses ? __('Tüm online eğitimleri kapsar') : __(':n eğitim kapsamda', ['n' => $p->courses_count]) }}</li>
                    </ul>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-sm">
                        <span class="text-muted">{{ __('Toplam ciro') }} <strong class="text-ink tabular-nums">{{ money((int) ($r?->t ?? 0)) }}</strong></span>
                        <span class="flex gap-3"><a href="{{ route('admin.plans.subscribers', ['plan' => $p->id, 'durum' => 'tumu']) }}" class="text-brand hover:underline">{{ __('Aboneler') }}</a><a href="{{ route('admin.plans.edit', $p) }}" class="font-medium text-brand hover:underline">{{ __('Düzenle') }}</a></span>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <div class="mt-10 grid gap-6 xl:grid-cols-2">
        <x-admin.section :title="__('Elle abonelik ver')" icon="plus">
            <form method="POST" action="{{ route('admin.plans.subscribers.store') }}" class="grid gap-3 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2"><x-ui.input name="email" type="email" :label="__('Kullanıcı e-postası')" :value="old('email')" required /></div>
                <x-ui.select name="subscription_plan_id" :label="__('Plan')" :value="old('subscription_plan_id')" :options="$plans->pluck('name', 'id')->all()" required />
                <x-ui.input name="gun" type="number" min="1" max="3650" :label="__('Süre (gün)')" :value="old('gun')" :placeholder="__('Plan dönemi')" />
                <div class="sm:col-span-2"><x-ui.button type="submit" size="sm">{{ __('Abonelik ver') }}</x-ui.button></div>
            </form>
        </x-admin.section>
        <x-admin.section :title="__('Son abonelikler')" icon="repeat">
            @forelse ($recent as $s)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2 text-sm last:border-0"><span class="min-w-0"><span class="font-medium">{{ $s->user?->name }}</span> · {{ $s->plan?->name }}</span><span class="text-muted">{{ tr_date($s->starts_at) }} – {{ tr_date($s->ends_at) }}</span></div>
            @empty
                <p class="text-sm text-muted">{{ __('Henüz abone yok') }}</p>
            @endforelse
        </x-admin.section>
    </div>
</x-layouts.admin>
