@php($me = auth()->user())
<nav class="-mx-1 mb-6 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Danışmanlık') }}">
    @foreach (array_filter([
        [__('Randevular'), route('admin.consulting.appointments'), 'randevular'],
        [__('Takvim'), route('admin.consulting.calendar'), 'takvim'],
        $me->hasRole('yonetici') ? [__('Paketler'), route('admin.consulting.packages'), 'paketler'] : null,
        $me->hasAnyRole(['yonetici', 'egitmen']) ? [__('Müsaitlik'), route('admin.consulting.availability'), 'musaitlik'] : null,
    ]) as [$label, $href, $key])
        <a href="{{ $href }}" @if ($tab === $key) aria-current="page" @endif @class(['inline-flex shrink-0 items-center whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $tab === $key, 'border-transparent text-muted hover:text-ink' => $tab !== $key])>{{ $label }}</a>
    @endforeach
</nav>
@if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
@if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
@if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
