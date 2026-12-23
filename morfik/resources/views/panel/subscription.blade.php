<x-layouts.panel :title="__('Aboneliğim')">
    <h1 class="text-3xl">{{ __('Aboneliğim') }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="mt-6 space-y-4">
        @if ($active)
            <x-ui.card class="space-y-2"><x-ui.badge tone="success">{{ __('Aktif') }}</x-ui.badge><h2 class="text-xl">{{ $active->plan->name }}</h2><p class="text-sm text-muted">{{ __(':d tarihine kadar geçerli', ['d' => tr_date($active->ends_at)]) }}@if ($active->cancelled_at) · {{ __('Yenilenmeyecek') }}@endif</p>
                @unless ($active->cancelled_at)<form method="POST" action="{{ url('/panel/abonelik/'.$active->id.'/iptal') }}" onsubmit="return confirm('{{ __('Abonelik iptal edilsin mi? Süre sonuna kadar erişiminiz sürer.') }}')">@csrf<button class="text-sm text-danger underline">{{ __('Aboneliği iptal et') }}</button></form>@endunless</x-ui.card>
        @else
            <x-ui.empty :title="__('Aktif aboneliğiniz yok')"><x-ui.button :href="url('/uyelik')">{{ __('Planları incele') }}</x-ui.button></x-ui.empty>
        @endif
        @if ($subscriptions->count() > ($active ? 1 : 0))<h2 class="pt-4 text-xl">{{ __('Geçmiş abonelikler') }}</h2>@foreach ($subscriptions->reject(fn ($s) => $active && $s->id === $active->id) as $s)<x-ui.card padding="p-3" class="flex justify-between text-sm"><span>{{ $s->plan->name }} · {{ tr_date($s->starts_at) }} – {{ tr_date($s->ends_at) }}</span><x-ui.badge>{{ $s->ends_at->isPast() ? __('Süresi doldu') : $s->status->label() }}</x-ui.badge></x-ui.card>@endforeach @endif
    </div>
</x-layouts.panel>
