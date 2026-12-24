<x-layouts.admin :title="__('Aboneler')" :subtitle="__('Abonelikleri uzatın, sonlandırın, dışa aktarın')">
    <x-slot:actions>
        <span class="hidden sm:inline-flex"><x-ui.button :href="route('admin.plans.index')" variant="ghost" size="sm">{{ __('Planlar') }}</x-ui.button></span>
        <x-ui.button :href="route('admin.plans.subscribers.export', request()->query() + ['format' => 'xlsx'])" variant="secondary" size="sm">{{ __('Excel') }}</x-ui.button>
        <x-ui.button :href="route('admin.plans.subscribers.export', request()->query())" variant="secondary" size="sm">{{ __('CSV') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <nav class="-mx-1 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Durum') }}">
        @foreach ($tabs as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['durum' => $key, 'page' => null]) }}" @if ($tab === $key) aria-current="page" @endif
               @class(['inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>
                {{ $label }}<span class="rounded-sm bg-paper px-1.5 text-xs tabular-nums text-muted">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
        <input type="hidden" name="durum" value="{{ $tab }}">
        <div class="w-56"><x-ui.input name="q" :value="$q" :placeholder="__('Ad veya e-posta…')" aria-label="{{ __('Ara') }}" /></div>
        <div class="w-48"><x-ui.select name="plan" :value="$plan" :options="$plans" :placeholder="__('Tüm planlar')" aria-label="{{ __('Plan') }}" /></div>
        <x-ui.button type="submit" variant="secondary">{{ __('Uygula') }}</x-ui.button>
    </form>

    <div class="mt-5">
        @if ($subscriptions->isEmpty())
            <x-ui.empty :title="__('Bu sekmede abone yok')" />
        @else
            <ul class="divide-y divide-line rounded-lg border border-line bg-surface">
                @foreach ($subscriptions as $s)
                    @php($days = $s->isActive() ? (int) ceil(now()->diffInDays($s->ends_at)) : null)
                    <li class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0">
                            <p class="font-medium"><a href="{{ route('admin.students.show', $s->user) }}" class="text-brand hover:underline">{{ $s->user?->name }}</a> <span class="text-sm font-normal text-muted">· {{ $s->user?->email }}</span></p>
                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
                                <span>{{ $s->plan?->name }}</span><span>· {{ tr_date($s->starts_at) }} – {{ tr_date($s->ends_at) }}</span>
                                @if ($s->isActive())<x-ui.badge :tone="$days <= 7 ? 'warning' : 'success'">{{ __(':n gün kaldı', ['n' => $days]) }}</x-ui.badge>@else<x-ui.badge>{{ $s->ends_at->isPast() && $s->status->value === 'active' ? __('Süresi doldu') : $s->status->label() }}</x-ui.badge>@endif
                                @if ($s->cancelled_at && $s->isActive())<x-ui.badge tone="neutral">{{ __('Yenilenmeyecek') }}</x-ui.badge>@endif
                                @if ($s->order)<a href="{{ route('admin.orders.show', $s->order) }}" class="text-brand hover:underline">{{ $s->order->number }}</a>@else<span>· {{ __('elle verildi') }}</span>@endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.plans.adjust', $s) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="ay" class="h-9 rounded-md border border-line-strong bg-surface px-2 text-sm" aria-label="{{ __('Uzatma süresi') }}">
                                @foreach ([1 => __('+1 ay'), 3 => __('+3 ay'), 6 => __('+6 ay'), 12 => __('+12 ay')] as $m => $l)<option value="{{ $m }}">{{ $l }}</option>@endforeach
                            </select>
                            <x-ui.button type="submit" size="sm" variant="secondary">{{ __('Uzat') }}</x-ui.button>
                            @if ($s->isActive())<button name="islem" value="iptal" class="text-sm text-danger underline" onclick="return confirm(@js(__('Abonelik hemen sonlandırılsın mı? Erişim kapanır.')))">{{ __('Sonlandır') }}</button>@endif
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="mt-6">{{ $subscriptions->links() }}</div>
</x-layouts.admin>
