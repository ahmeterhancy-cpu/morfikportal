<x-layouts.admin :title="$student->name">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="grid max-w-5xl gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <x-ui.card class="space-y-2"><h2 class="text-xl">{{ __('Erişimler') }}</h2>
                @forelse ($student->enrollments as $e)<p class="flex flex-wrap items-center justify-between gap-2 text-sm"><span>{{ $e->course->title }} <span class="text-muted">· {{ $e->source->label() }} · {{ tr_date($e->starts_at ?? $e->created_at) }}</span></span><span class="flex items-center gap-2"><x-ui.badge :tone="$e->status->value === 'active' ? 'success' : 'neutral'">{{ $e->status->label() }}</x-ui.badge>@if ($e->status->value === 'active')<form method="POST" action="{{ route('admin.students.revoke', [$student, $e]) }}" onsubmit="return confirm('{{ __('Erişim kaldırılsın mı?') }}')">@csrf @method('DELETE')<button class="text-danger">{{ __('Kaldır') }}</button></form>@endif</span></p>@empty<p class="text-sm text-muted">{{ __('Erişim yok.') }}</p>@endforelse
                <form method="POST" action="{{ route('admin.students.grant', $student) }}" class="flex flex-wrap items-end gap-3 border-t border-line pt-3">@csrf<div class="min-w-48 flex-1"><x-ui.select name="course_id" :label="__('Elle erişim ver')" :options="$courses" /></div><x-ui.button type="submit" size="sm">{{ __('Ver') }}</x-ui.button></form></x-ui.card>
            <x-ui.card class="space-y-2"><h2 class="text-xl">{{ __('Siparişler') }}</h2>@forelse ($student->orders->sortByDesc('id') as $o)<p class="flex justify-between text-sm"><a class="text-brand hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a><span>{{ money($o->total) }} · {{ $o->status->label() }}</span></p>@empty<p class="text-sm text-muted">{{ __('Sipariş yok.') }}</p>@endforelse</x-ui.card>
            <x-ui.card class="space-y-2 text-sm"><h2 class="text-xl">{{ __('Biletler, hak ve abonelikler') }}</h2>
                @foreach ($student->tickets as $t)<p>🎟 {{ $t->session->course->title }} · {{ tr_date($t->session->starts_at) }} · {{ $t->status->label() }}</p>@endforeach
                @foreach ($student->consultingCredits as $c)<p>🗓 {{ $c->package->title }} · {{ $c->remaining }}/{{ $c->total }}</p>@endforeach
                @foreach ($student->subscriptions as $s)<p>🔁 {{ $s->plan->name }} · {{ tr_date($s->ends_at) }}'e kadar · {{ $s->status->label() }}</p>@endforeach
                @foreach ($student->certificates as $c)<p>🏅 {{ $c->course->title }} · {{ $c->number }}</p>@endforeach</x-ui.card>
        </div>
        <x-ui.card class="h-fit space-y-1 text-sm"><h2 class="text-lg">{{ __('Profil') }}</h2><p class="font-medium">{{ $student->name }}</p><p>{{ $student->email }} @if ($student->hasVerifiedEmail())<x-ui.badge tone="success">{{ __('Doğrulandı') }}</x-ui.badge>@endif</p><p>{{ $student->phone }}</p><p class="text-muted">{{ __('Kayıt') }}: {{ tr_date($student->created_at) }}</p>@if ($student->last_login_at)<p class="text-muted">{{ __('Son giriş') }}: {{ $student->last_login_at->format('d.m.Y H:i') }}</p>@endif</x-ui.card>
    </div>
</x-layouts.admin>
