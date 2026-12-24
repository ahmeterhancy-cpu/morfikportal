@php($activeEnrollments = $student->enrollments->where('status.value', 'active'))
<x-layouts.admin :title="$student->name" :subtitle="$student->email">
    <x-slot:actions>
        <x-ui.button :href="route('admin.users.edit', $student)" variant="secondary" size="sm">{{ __('Hesabı düzenle') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    @if ($student->deletion_requested_at)
        <x-ui.alert tone="warning" class="mb-4">{{ __('Bu öğrenci :d tarihinde hesap kapatma talebinde bulundu.', ['d' => $student->deletion_requested_at->format('d.m.Y H:i')]) }} <a href="{{ route('admin.deletions.index') }}" class="font-medium underline">{{ __('Talepleri aç') }}</a></x-ui.alert>
    @endif

    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.stat :label="__('Aktif eğitim')" :value="$activeEnrollments->count()" icon="book" />
        <x-admin.stat :label="__('Toplam harcama')" :value="money($spent)" icon="wallet" tone="success" />
        <x-admin.stat :label="__('Sertifika')" :value="$student->certificates->count()" icon="award" tone="accent" />
        <x-admin.stat :label="__('Son giriş')" :value="$student->last_login_at?->format('d.m.Y') ?? '—'" icon="clock" tone="warning" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <x-admin.section :title="__('Eğitimler')" icon="book">
                <ul class="divide-y divide-line">
                    @forelse ($student->enrollments as $e)
                        <li class="py-3 first:pt-0">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-medium break-words">{{ $e->course?->title ?? __('Silinmiş eğitim') }}</p>
                                    <p class="text-sm text-muted">{{ $e->source->label() }} · {{ tr_date($e->starts_at ?? $e->created_at) }}@if ($e->ends_at) → {{ tr_date($e->ends_at) }}@endif @if ($e->completed_at) · {{ __('Tamamlandı') }}@endif</p>
                                </div>
                                <span class="flex items-center gap-3">
                                    <x-ui.badge :tone="$e->status->value === 'active' ? 'success' : 'neutral'">{{ $e->status->label() }}</x-ui.badge>
                                    @if ($e->status->value === 'active')
                                        <form method="POST" action="{{ route('admin.students.revoke', [$student, $e]) }}" onsubmit="return confirm(@js(__('Erişim kaldırılsın mı?')))">@csrf @method('DELETE')<button class="text-sm text-danger hover:underline">{{ __('Kaldır') }}</button></form>
                                    @endif
                                </span>
                            </div>
                            @if ($p = $progress[$e->id] ?? null)
                                <div class="mt-2 flex items-center gap-3"><div class="flex-1"><x-ui.progress :value="$p['percent']" /></div><span class="shrink-0 text-xs tabular-nums text-muted">{{ __(':d/:t ders · %:p', ['d' => $p['done'], 't' => $p['total'], 'p' => $p['percent']]) }}</span></div>
                            @endif
                        </li>
                    @empty
                        <li class="py-2 text-sm text-muted">{{ __('Eğitim kaydı yok.') }}</li>
                    @endforelse
                </ul>
                @if ($courses)
                    <form method="POST" action="{{ route('admin.students.grant', $student) }}" class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-[1fr_11rem_auto] sm:items-end">
                        @csrf
                        <x-ui.select name="course_id" :label="__('Elle erişim ver')" :options="$courses" :placeholder="__('Eğitim seçin')" required />
                        <x-ui.input name="ends_at" type="date" :label="__('Bitiş (boş: süresiz)')" />
                        <x-ui.button type="submit" size="sm" class="h-[42px]">{{ __('Ver') }}</x-ui.button>
                    </form>
                @endif
            </x-admin.section>

            <x-admin.section :title="__('Siparişler')" icon="receipt">
                <ul class="divide-y divide-line text-sm">
                    @forelse ($student->orders as $o)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 first:pt-0">
                            <span class="min-w-0"><a class="font-medium text-brand hover:underline" href="{{ route('admin.orders.show', $o) }}">{{ $o->number }}</a> <span class="text-muted">· {{ tr_date($o->created_at) }} · {{ $o->items->pluck('title')->implode(', ') }}</span></span>
                            <span class="flex items-center gap-2"><span class="tabular-nums">{{ money($o->total) }}</span><x-ui.badge :tone="$o->status->value === 'paid' ? 'success' : 'neutral'">{{ $o->status->label() }}</x-ui.badge></span>
                        </li>
                    @empty
                        <li class="py-2 text-muted">{{ __('Sipariş yok.') }}</li>
                    @endforelse
                </ul>
            </x-admin.section>

            <x-admin.section :title="__('Biletler, randevular ve abonelik')" icon="ticket">
                <div class="space-y-5 text-sm">
                    <div>
                        <h3 class="mb-1.5 font-medium">{{ __('Biletler') }}</h3>
                        @forelse ($student->tickets as $t)
                            <p class="flex flex-wrap justify-between gap-2 py-1"><span>{{ $t->session?->course?->title }} <span class="text-muted">· {{ $t->session ? tr_date($t->session->starts_at) : '' }} · {{ $t->code }}</span></span><x-ui.badge>{{ $t->status->label() }}</x-ui.badge></p>
                        @empty<p class="text-muted">{{ __('Bilet yok.') }}</p>@endforelse
                    </div>
                    <div>
                        <h3 class="mb-1.5 font-medium">{{ __('Danışmanlık hakları ve randevular') }}</h3>
                        @foreach ($student->consultingCredits as $c)
                            <p class="py-1">{{ $c->package?->title }} <span class="text-muted">· {{ __(':r / :t hak kaldı', ['r' => $c->remaining, 't' => $c->total]) }}</span></p>
                        @endforeach
                        @foreach ($student->appointments as $a)
                            <p class="flex flex-wrap justify-between gap-2 py-1"><span>{{ $a->starts_at->format('d.m.Y H:i') }} <span class="text-muted">· {{ $a->credit?->package?->title }} · {{ $a->instructor?->name }}</span></span><x-ui.badge>{{ $a->status->label() }}</x-ui.badge></p>
                        @endforeach
                        @if ($student->consultingCredits->isEmpty() && $student->appointments->isEmpty())<p class="text-muted">{{ __('Danışmanlık kaydı yok.') }}</p>@endif
                    </div>
                    <div>
                        <h3 class="mb-1.5 font-medium">{{ __('Abonelik') }}</h3>
                        @forelse ($student->subscriptions as $s)
                            <p class="flex flex-wrap justify-between gap-2 py-1"><span>{{ $s->plan?->name }} <span class="text-muted">· {{ __(':d tarihine kadar', ['d' => tr_date($s->ends_at)]) }}</span></span><x-ui.badge :tone="$s->status->value === 'active' ? 'success' : 'neutral'">{{ $s->status->label() }}</x-ui.badge></p>
                        @empty<p class="text-muted">{{ __('Abonelik yok.') }}</p>@endforelse
                    </div>
                    <div>
                        <h3 class="mb-1.5 font-medium">{{ __('Sertifikalar') }}</h3>
                        @forelse ($student->certificates as $c)
                            <p class="py-1">{{ $c->course?->title }} <span class="text-muted">· {{ $c->number }} · {{ tr_date($c->issued_at) }}</span></p>
                        @empty<p class="text-muted">{{ __('Sertifika yok.') }}</p>@endforelse
                    </div>
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Sorular ve yorumlar')" icon="help">
                <div class="space-y-2 text-sm">
                    @foreach ($student->questions as $q)
                        <p class="flex flex-wrap justify-between gap-2"><span class="min-w-0 break-words">{{ str($q->body)->limit(90) }} <span class="text-muted">· {{ $q->course?->title }}</span></span><x-ui.badge :tone="$q->answers_count ? 'success' : 'warning'">{{ $q->answers_count ? __('Yanıtlandı') : __('Yanıt bekliyor') }}</x-ui.badge></p>
                    @endforeach
                    @foreach ($student->reviews as $r)
                        <p class="flex flex-wrap justify-between gap-2"><span class="min-w-0 break-words"><span class="text-accent" aria-label="{{ __(':n yıldız', ['n' => $r->rating]) }}">{{ str_repeat('★', $r->rating) }}</span> {{ str($r->body)->limit(80) }} <span class="text-muted">· {{ $r->course?->title }}</span></span><x-ui.badge>{{ $r->status->label() }}</x-ui.badge></p>
                    @endforeach
                    @if ($student->questions->isEmpty() && $student->reviews->isEmpty())<p class="text-muted">{{ __('Soru veya yorum yok.') }}</p>@endif
                </div>
            </x-admin.section>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.section :title="__('Profil')" icon="user">
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-muted">{{ __('E-posta') }}</dt><dd class="break-all">{{ $student->email }} @if ($student->hasVerifiedEmail())<x-ui.badge tone="success">{{ __('Doğrulandı') }}</x-ui.badge>@else<x-ui.badge tone="warning">{{ __('Doğrulanmadı') }}</x-ui.badge>@endif</dd></div>
                    <div><dt class="text-muted">{{ __('Telefon') }}</dt><dd>{{ $student->phone ?: '—' }}</dd></div>
                    <div><dt class="text-muted">{{ __('Kayıt') }}</dt><dd>{{ $student->created_at->format('d.m.Y H:i') }}</dd></div>
                    <div><dt class="text-muted">{{ __('Son giriş') }}</dt><dd>{{ $student->last_login_at?->format('d.m.Y H:i') ?? '—' }}</dd></div>
                </dl>
                <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                    @unless ($student->hasVerifiedEmail())
                        <form method="POST" action="{{ route('admin.students.verify', $student) }}">@csrf<x-ui.button type="submit" size="sm" variant="secondary">{{ __('E-postayı doğrula') }}</x-ui.button></form>
                    @endunless
                    <form method="POST" action="{{ route('admin.students.reset-link', $student) }}">@csrf<x-ui.button type="submit" size="sm" variant="secondary">{{ __('Parola bağlantısı gönder') }}</x-ui.button></form>
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Yönetici notu')" icon="file">
                <form method="POST" action="{{ route('admin.students.note', $student) }}" class="space-y-3">
                    @csrf
                    <x-ui.textarea name="admin_note" rows="4" aria-label="{{ __('Yönetici notu') }}">{{ $student->admin_note }}</x-ui.textarea>
                    <x-ui.button type="submit" size="sm">{{ __('Notu kaydet') }}</x-ui.button>
                </form>
            </x-admin.section>

            <x-admin.section :title="__('İzin kayıtları')" icon="shield">
                <ul class="space-y-1.5 text-sm">
                    @forelse ($student->consents as $c)
                        <li class="flex justify-between gap-2"><span>{{ $c->type->label() }}</span><span class="text-muted">{{ $c->granted ? __('Verdi') : __('Geri aldı') }} · {{ $c->created_at->format('d.m.Y') }}</span></li>
                    @empty
                        <li class="text-muted">{{ __('İzin kaydı yok.') }}</li>
                    @endforelse
                </ul>
            </x-admin.section>
        </div>
    </div>
</x-layouts.admin>
