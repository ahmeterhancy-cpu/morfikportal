@php($S = \App\Enums\OrderStatus::class)
<x-layouts.admin :title="$order->number" :subtitle="__(':d tarihli sipariş · :n', ['d' => $order->created_at->format('d.m.Y H:i'), 'n' => $order->user->name])">
    <x-slot:actions>
        <span class="hidden sm:inline-flex"><x-ui.button :href="route('admin.orders.index')" variant="ghost" size="sm">{{ __('Siparişler') }}</x-ui.button></span>
        <x-ui.button :href="route('admin.orders.pdf', $order)" variant="secondary" size="sm">{{ __('PDF özet') }}</x-ui.button>
    </x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <x-admin.section :title="__('Kalemler')" icon="receipt">
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <x-ui.badge :tone="$order->statusTone()">{{ $order->status->label() }}</x-ui.badge>
                    <span class="text-sm text-muted">{{ $order->payment_method?->label() ?? __('Ücretsiz') }}</span>
                    @if ($order->paid_at)<span class="text-sm text-muted">· {{ __('Ödeme: :d', ['d' => $order->paid_at->format('d.m.Y H:i')]) }}</span>@endif
                    @if ($order->status === $S::Pending && $order->expires_at)<span class="text-sm text-muted">· {{ __('Son ödeme: :d', ['d' => $order->expires_at->format('d.m.Y H:i')]) }}</span>@endif
                </div>
                <ul class="divide-y divide-line text-sm">
                    @foreach ($order->items as $i)
                        <li class="flex justify-between gap-3 py-2.5">
                            <span class="min-w-0">
                                <span class="block break-words font-medium">{{ $i->title }}@if ($i->quantity > 1) <span class="font-normal text-muted">× {{ $i->quantity }}</span>@endif</span>
                                <span class="text-xs text-muted">{{ \App\Services\Sales\SalesGroups::label($i->purchasable_type) }}@if ($i->quantity > 1) · {{ money($i->unit_price) }} / {{ __('adet') }}@endif</span>
                                @if ($i->meta['overbooked'] ?? false) <x-ui.badge tone="warning">{{ __('Fazla satış') }}</x-ui.badge>@endif
                            </span>
                            <span class="shrink-0 tabular-nums">{{ money($i->total) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-2 space-y-1 border-t border-line pt-3 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">{{ __('Ara toplam') }}</dt><dd class="tabular-nums">{{ money($order->subtotal) }}</dd></div>
                    @if ($order->discount_total)<div class="flex justify-between"><dt class="text-muted">{{ __('İndirim') }} @if ($order->coupon)<a href="{{ route('admin.coupons.show', $order->coupon) }}" class="font-mono text-brand hover:underline">{{ $order->coupon_code }}</a>@elseif ($order->coupon_code)<span class="font-mono">{{ $order->coupon_code }}</span>@endif</dt><dd class="tabular-nums text-success">−{{ money($order->discount_total) }}</dd></div>@endif
                    @if ($order->needsShipping())<div class="flex justify-between"><dt class="text-muted">{{ __('Kargo') }}</dt><dd class="tabular-nums">{{ $order->shipping_total ? money($order->shipping_total) : __('Ücretsiz') }}</dd></div>@endif
                    <div class="flex justify-between text-base font-semibold"><dt>{{ __('Toplam (KDV dahil)') }}</dt><dd class="tabular-nums">{{ money($order->total) }}</dd></div>
                </dl>
            </x-admin.section>

            <x-admin.section :title="__('Teslim edilenler')" icon="check">
                @if ($enrollments->isEmpty() && $tickets->isEmpty() && $credits->isEmpty() && $subscriptions->isEmpty())
                    <p class="text-sm text-muted">{{ $order->status === $S::Paid ? __('Bu sipariş için erişim kaydı yok (mağaza ürünü olabilir).') : __('Ödeme onaylanınca erişimler burada listelenir.') }}</p>
                @else
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($enrollments as $e)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5"><span><strong>{{ $e->course?->title }}</strong> · {{ __('eğitim erişimi') }} · {{ $e->ends_at ? __(':d tarihine kadar', ['d' => tr_date($e->ends_at)]) : __('süresiz') }}</span><x-ui.badge :tone="$e->status->value === 'active' ? 'success' : 'danger'">{{ $e->status->label() }}</x-ui.badge></li>
                        @endforeach
                        @foreach ($tickets as $t)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5"><span><strong class="font-mono">{{ $t->code }}</strong> · {{ $t->session?->course?->title }} · {{ $t->session?->starts_at?->format('d.m.Y H:i') }}</span><x-ui.badge :tone="$t->status->value === 'cancelled' ? 'danger' : 'success'">{{ $t->status->label() }}</x-ui.badge></li>
                        @endforeach
                        @foreach ($credits as $c)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5"><span><strong>{{ $c->package?->title }}</strong> · {{ __('görüşme hakkı :r / :t', ['r' => $c->remaining, 't' => $c->total]) }}@if ($c->expires_at) · {{ __('son: :d', ['d' => tr_date($c->expires_at)]) }}@endif</span><x-ui.badge :tone="$c->remaining > 0 ? 'success' : 'neutral'">{{ $c->remaining > 0 ? __('Kullanılabilir') : __('Kalmadı') }}</x-ui.badge></li>
                        @endforeach
                        @foreach ($subscriptions as $s)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2.5"><span><strong>{{ $s->plan?->name }}</strong> · {{ tr_date($s->starts_at) }} – {{ tr_date($s->ends_at) }}</span><x-ui.badge :tone="$s->isActive() ? 'success' : 'neutral'">{{ $s->isActive() ? __('Aktif') : $s->status->label() }}</x-ui.badge></li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.section>

            <x-admin.section :title="__('Ödemeler')" icon="card">
                @forelse ($order->payments as $p)
                    <div class="border-b border-line py-2.5 text-sm last:border-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span><strong>{{ $p->provider }}</strong> · <span class="font-mono text-xs">{{ $p->provider_reference }}</span> · {{ money($p->amount) }}</span>
                            <span class="flex items-center gap-2 text-muted">{{ $p->created_at->format('d.m.Y H:i') }} <x-ui.badge :tone="$p->status->value === 'succeeded' ? 'success' : ($p->status->value === 'failed' ? 'danger' : 'warning')">{{ $p->status->label() }}</x-ui.badge></span>
                        </div>
                        @if ($p->raw)
                            <details class="mt-1 text-xs"><summary class="cursor-pointer text-brand">{{ __('Ham kayıt') }}</summary><pre class="mt-1 max-h-60 overflow-auto rounded-md bg-paper p-2 whitespace-pre-wrap break-all">{{ json_encode($p->raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></details>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-muted">{{ $order->payment_method === \App\Enums\PaymentMethod::BankTransfer ? __('Ödeme kaydı yok (havale bekleniyor).') : __('Ödeme kaydı yok.') }}</p>
                @endforelse
                @if ($order->bankTransfers->isNotEmpty())
                    <h3 class="mt-4 text-sm font-semibold">{{ __('Havale dekontları') }}</h3>
                    <ul class="mt-1 space-y-1 text-sm">
                        @foreach ($order->bankTransfers as $t)
                            <li class="flex flex-wrap items-center gap-3">{{ $t->created_at->format('d.m.Y H:i') }} @if ($t->receipt_path)<a class="text-brand underline" href="{{ route('admin.orders.receipt', $t) }}">{{ __('Dekontu indir') }}</a>@endif @if ($t->note)<span class="text-muted">{{ $t->note }}</span>@endif @if ($t->approved_at)<x-ui.badge tone="success">{{ __('Onaylandı') }}@if ($t->approver) · {{ $t->approver->name }}@endif</x-ui.badge>@elseif ($t->rejected_at)<x-ui.badge tone="danger">{{ __('Reddedildi') }}</x-ui.badge>@endif</li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.section>

            @if ($order->status === $S::Refunded)
                <x-admin.section :title="__('İade')" icon="repeat">
                    <dl class="grid gap-2 text-sm sm:grid-cols-2">
                        <div><dt class="text-muted">{{ __('Tarih') }}</dt><dd>{{ $order->refunded_at?->format('d.m.Y H:i') ?? '—' }}</dd></div>
                        <div><dt class="text-muted">{{ __('İşlemi yapan') }}</dt><dd>{{ $order->refunder?->name ?? '—' }}</dd></div>
                        <div><dt class="text-muted">{{ __('Neden') }}</dt><dd>{{ $order->refund_reason ?? '—' }}</dd></div>
                        <div><dt class="text-muted">{{ __('Referans') }}</dt><dd class="font-mono">{{ $order->refund_reference ?? '—' }}</dd></div>
                    </dl>
                </x-admin.section>
            @endif

            @if ($order->events->isNotEmpty())
                <x-admin.section :title="__('İşlem geçmişi')" icon="clock">
                    <ul class="space-y-1.5 text-sm">
                        @foreach ($order->events as $ev)
                            <li class="flex flex-wrap gap-x-2"><span class="tabular-nums text-muted">{{ $ev->created_at->format('d.m.Y H:i') }}</span><span class="font-medium">{{ $ev->label() }}</span><span class="text-muted">· {{ $ev->user?->name ?? __('Sistem') }}</span>@if ($ev->note)<span class="break-words text-muted">· {{ $ev->note }}</span>@endif</li>
                        @endforeach
                    </ul>
                </x-admin.section>
            @endif
        </div>

        <aside class="min-w-0 space-y-6">
            <x-admin.section :title="__('İşlemler')" icon="settings">
                <div class="space-y-3">
                    @if ($order->awaitsTransfer())
                        <form method="POST" action="{{ route('admin.orders.approve', $order) }}" onsubmit="return confirm(@js(__('Havale alındı olarak onaylansın mı?')))">@csrf<x-ui.button type="submit" class="w-full">{{ __('Havaleyi onayla') }}</x-ui.button></form>
                        <form method="POST" action="{{ route('admin.orders.reject', $order) }}" class="space-y-2">@csrf<x-ui.input name="note" :placeholder="__('Ret nedeni')" aria-label="{{ __('Ret nedeni') }}" /><x-ui.button type="submit" variant="secondary" class="w-full">{{ __('Reddet ve iptal et') }}</x-ui.button></form>
                    @endif
                    @if (in_array($order->status, [$S::Pending, $S::Failed], true))
                        <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" onsubmit="return confirm(@js(__('Sipariş iptal edilsin mi?')))">@csrf<x-ui.button type="submit" variant="ghost" class="w-full">{{ __('Siparişi iptal et') }}</x-ui.button></form>
                    @endif
                    @if ($order->status === $S::Paid)
                        <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="space-y-2" onsubmit="return confirm(@js(__('Sipariş iade edilsin ve erişimler/biletler geri alınsın mı?')))">
                            @csrf
                            <x-ui.input name="reason" :label="__('İade nedeni')" maxlength="255" />
                            @if ($order->payment_method === \App\Enums\PaymentMethod::BankTransfer)<x-ui.input name="reference" :label="__('İade havale referansı')" maxlength="100" />@endif
                            <x-ui.button type="submit" variant="danger" class="w-full">{{ __('İade et ve teslimatı geri al') }}</x-ui.button>
                        </form>
                    @endif
                    @if (in_array($order->status, [$S::Cancelled, $S::Refunded], true))<p class="text-sm text-muted">{{ __('Bu sipariş için işlem yok.') }}</p>@endif
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Müşteri')" icon="user">
                <div class="space-y-1 text-sm">
                    <a href="{{ route('admin.students.show', $order->user) }}" class="font-medium text-brand hover:underline">{{ $order->user->name }}</a>
                    <p class="break-words">{{ $order->user->email }}</p>
                    @if ($order->billing['phone'] ?? $order->user->phone)<p>{{ $order->billing['phone'] ?? $order->user->phone }}</p>@endif
                    @if ($otherOrders)<p><a href="{{ route('admin.orders.index', ['q' => $order->user->email]) }}" class="text-brand hover:underline">{{ __('Diğer siparişleri (:n)', ['n' => $otherOrders]) }}</a></p>@endif
                    @if ($order->customer_note)<p class="border-t border-line pt-2 text-muted">{{ $order->customer_note }}</p>@endif
                </div>
            </x-admin.section>

            <x-admin.section :title="__('Fatura')" icon="file">
                <div class="space-y-1 text-sm">
                    <p class="font-medium">{{ $order->billing['name'] ?? $order->user->name }}</p>
                    @if (! empty($order->billing['tax_number']))<p class="text-muted">{{ $order->billing['tax_office'] ?? '' }} {{ $order->billing['tax_number'] }}</p>@endif
                    @if (! empty($order->billing['address']))<p class="text-muted">{{ $order->billing['address'] }}</p>@endif
                </div>
                <form method="POST" action="{{ route('admin.orders.invoice', $order) }}" class="mt-3 grid gap-2 border-t border-line pt-3">
                    @csrf
                    <x-ui.input name="number" :label="__('Fatura no')" :value="old('number', $invoice?->number)" maxlength="60" />
                    <x-ui.input name="issued_at" type="date" :label="__('Fatura tarihi')" :value="old('issued_at', $invoice?->issued_at?->toDateString())" />
                    <x-ui.button type="submit" size="sm" variant="secondary">{{ __('Fatura bilgisini kaydet') }}</x-ui.button>
                </form>
            </x-admin.section>

            @if ($order->needsShipping())
                <x-admin.section :title="__('Kargo')" icon="truck">
                    <div class="space-y-3 text-sm">
                        @if ($order->shippingStatusLabel())<x-ui.badge :tone="$order->shipping_status === 'shipped' ? 'success' : 'warning'">{{ $order->shippingStatusLabel() }}</x-ui.badge>@endif
                        <p>{{ $order->shippingAddressText() }}</p>
                        @if ($order->status === $S::Paid)
                            <form method="POST" action="{{ route('admin.orders.ship', $order) }}" class="space-y-2 border-t border-line pt-3">@csrf
                                <x-ui.input name="carrier" :label="__('Kargo firması')" :value="old('carrier', $order->carrier)" required />
                                <x-ui.input name="tracking_number" :label="__('Takip numarası')" :value="old('tracking_number', $order->tracking_number)" required />
                                <x-ui.button type="submit" size="sm" class="w-full">{{ $order->shipping_status === 'shipped' ? __('Kargo bilgisini güncelle') : __('Kargoya verildi, müşteriye bildir') }}</x-ui.button>
                            </form>
                        @else<p class="text-muted">{{ __('Ödeme onaylanınca kargo bilgisi girilebilir.') }}</p>@endif
                    </div>
                </x-admin.section>
            @endif

            <x-admin.section :title="__('Yönetici notu')" icon="type">
                <form method="POST" action="{{ route('admin.orders.note', $order) }}" class="space-y-2">
                    @csrf
                    <x-ui.textarea name="admin_note" rows="3" aria-label="{{ __('Yönetici notu') }}" :placeholder="__('Yalnız yönetimde görünür')">{{ old('admin_note', $order->admin_note) }}</x-ui.textarea>
                    <x-ui.button type="submit" size="sm" variant="secondary">{{ __('Notu kaydet') }}</x-ui.button>
                </form>
            </x-admin.section>
        </aside>
    </div>
</x-layouts.admin>
