{{-- Sipariş özeti PDF'i (dompdf). Renkler docs/07 token değerleri; dompdf CSS değişkeni desteklemediği için burada yazılı. --}}
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<title>{{ __('Sipariş özeti') }} {{ $order->number }}</title>
<style>
    @page { margin: 28mm 18mm 22mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #14181f; line-height: 1.45; }
    h1 { font-size: 16pt; margin: 0 0 2mm; color: #7027b5; }
    .muted { color: #596270; }
    .head { width: 100%; border-bottom: 1px solid #e1e4e9; padding-bottom: 4mm; margin-bottom: 6mm; }
    .head td { vertical-align: top; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 4mm; }
    table.items th { text-align: left; font-size: 9pt; color: #596270; border-bottom: 1px solid #c7ccd4; padding: 2mm 1mm; }
    table.items td { border-bottom: 1px solid #e1e4e9; padding: 2.2mm 1mm; }
    .right { text-align: right; }
    table.totals { width: 60%; margin-left: 40%; margin-top: 4mm; border-collapse: collapse; }
    table.totals td { padding: 1.2mm 1mm; }
    table.totals tr.grand td { border-top: 1px solid #c7ccd4; font-weight: bold; font-size: 11pt; }
    .box { border: 1px solid #e1e4e9; padding: 3mm 4mm; margin-top: 6mm; }
    .note { margin-top: 10mm; font-size: 8.5pt; color: #596270; }
    .badge { display: inline-block; padding: 0.6mm 2mm; border-radius: 2mm; background: #f5effc; color: #7027b5; font-size: 9pt; }
</style>
</head>
<body>
    <table class="head"><tr>
        <td>
            <h1>{{ __('Sipariş özeti') }}</h1>
            <div><strong>{{ $order->number }}</strong> · <span class="badge">{{ $order->status->label() }}</span></div>
            <div class="muted">{{ __('Sipariş tarihi') }}: {{ $order->created_at->format('d.m.Y H:i') }}@if ($order->paid_at) · {{ __('Ödeme') }}: {{ $order->paid_at->format('d.m.Y H:i') }}@endif</div>
        </td>
        <td class="right">
            <strong>{{ $company['title'] }}</strong>
            @if ($company['tax_office'] || $company['tax_number'])<div class="muted">{{ $company['tax_office'] }} {{ $company['tax_number'] }}</div>@endif
            <div class="muted">{{ parse_url((string) config('app.url'), PHP_URL_HOST) }}</div>
        </td>
    </tr></table>

    <table style="width:100%"><tr>
        <td style="width:50%; vertical-align:top">
            <div class="muted">{{ __('Müşteri') }}</div>
            <strong>{{ $order->billing['name'] ?? $order->user->name }}</strong><br>
            {{ $order->billing['email'] ?? $order->user->email }}<br>
            @if ($order->billing['phone'] ?? $order->user->phone){{ $order->billing['phone'] ?? $order->user->phone }}<br>@endif
            @if (! empty($order->billing['tax_number'])){{ $order->billing['tax_office'] ?? '' }} {{ $order->billing['tax_number'] }}<br>@endif
            @if (! empty($order->billing['address'])){{ $order->billing['address'] }}@endif
        </td>
        <td style="width:50%; vertical-align:top">
            @if ($order->needsShipping())
                <div class="muted">{{ __('Teslimat adresi') }}</div>
                {{ $order->shippingAddressText() }}
                @if ($order->tracking_number)<br>{{ $order->carrier }} · {{ __('Takip no') }}: {{ $order->tracking_number }}@endif
            @endif
        </td>
    </tr></table>

    <table class="items">
        <thead><tr><th>{{ __('Ürün') }}</th><th class="right">{{ __('Adet') }}</th><th class="right">{{ __('Birim') }}</th><th class="right">{{ __('Tutar') }}</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr><td>{{ $item->title }}<br><span class="muted">{{ \App\Services\Sales\SalesGroups::label($item->purchasable_type) }}</span></td><td class="right">{{ $item->quantity }}</td><td class="right">{{ money($item->unit_price) }}</td><td class="right">{{ money($item->total) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ __('Ara toplam') }}</td><td class="right">{{ money($order->subtotal) }}</td></tr>
        @if ($order->discount_total)<tr><td>{{ __('İndirim') }}@if ($order->coupon_code) ({{ $order->coupon_code }})@endif</td><td class="right">−{{ money($order->discount_total) }}</td></tr>@endif
        @if ($order->needsShipping())<tr><td>{{ __('Kargo') }}</td><td class="right">{{ $order->shipping_total ? money($order->shipping_total) : __('Ücretsiz') }}</td></tr>@endif
        <tr class="grand"><td>{{ __('Toplam (KDV dahil)') }}</td><td class="right">{{ money($order->total) }}</td></tr>
        <tr><td class="muted">{{ __('Ödeme yöntemi') }}</td><td class="right muted">{{ $order->payment_method?->label() ?? __('Ücretsiz') }}</td></tr>
    </table>

    @if ($invoice?->number)
        <div class="box">{{ __('Fatura no') }}: <strong>{{ $invoice->number }}</strong>@if ($invoice->issued_at) · {{ $invoice->issued_at->format('d.m.Y') }}@endif</div>
    @endif
    @if ($order->status === \App\Enums\OrderStatus::Refunded)
        <div class="box">{{ __('Bu sipariş iade edilmiştir') }}@if ($order->refunded_at) ({{ $order->refunded_at->format('d.m.Y') }})@endif.</div>
    @endif

    <p class="note">{{ __('Bu belge sipariş özetidir, fatura yerine geçmez.') }}</p>
</body>
</html>
