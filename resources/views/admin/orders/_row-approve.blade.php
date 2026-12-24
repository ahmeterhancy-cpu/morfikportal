{{-- Listede havale onayı: dekont yüklendiyse işaret + hızlı onay. --}}
@if ($o->awaitsTransfer())
    <div class="mt-2 flex flex-wrap items-center gap-2">
        @if ($o->bankTransfers->whereNotNull('receipt_path')->isNotEmpty())<x-ui.badge tone="brand">{{ __('Dekont var') }}</x-ui.badge>@endif
        <form method="POST" action="{{ route('admin.orders.approve', $o) }}" onsubmit="return confirm(@js(__(':n havalesi alındı olarak onaylansın mı? Erişim hemen açılır.', ['n' => $o->number])))">
            @csrf
            <button type="submit" class="text-xs font-medium text-brand underline">{{ __('Onayla') }}</button>
        </form>
    </div>
@endif
