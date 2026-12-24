<x-layouts.admin :title="__('E-posta şablonları')" :subtitle="__('İşlemsel e-postaların konu ve metni')">
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (in_array(config('mail.default'), ['log', 'array'], true))<x-ui.alert tone="warning" class="mb-6">{{ __('E-posta gönderimi kapalı (MAIL_MAILER=:m): e-postalar yalnız günlüğe yazılıyor.', ['m' => config('mail.default')]) }}</x-ui.alert>@endif
    <div class="max-w-4xl space-y-8">
        @foreach ($catalog as $group => $items)
            <section>
                <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-muted">{{ $group }}</h2>
                <ul class="divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface">
                    @foreach ($items as $key => $def)
                        @php($t = $saved[$key] ?? null)
                        <li class="flex flex-wrap items-center gap-3 p-3">
                            <span class="min-w-0 flex-1">
                                <a href="{{ route('admin.notification-templates.edit', $key) }}" class="font-medium text-brand hover:underline">{{ $def['label'] }}</a>
                                <span class="block truncate text-xs text-muted">{{ $t?->is_active ? $t->subject : $def['subject'] }}</span>
                            </span>
                            <span class="text-xs tabular-nums text-muted">{{ __('30 günde :n', ['n' => $sent[$key] ?? 0]) }}</span>
                            @if ($t && $t->is_active)<x-ui.badge tone="accent">{{ __('Özelleştirildi') }}</x-ui.badge>
                            @elseif ($t)<x-ui.badge tone="neutral">{{ __('Özel metin kapalı') }}</x-ui.badge>
                            @else<x-ui.badge tone="neutral">{{ __('Varsayılan') }}</x-ui.badge>@endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-layouts.admin>
