<x-layouts.admin :title="__('Mesajlar')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><form method="GET" class="w-48"><x-ui.select name="durum" aria-label="{{ __('Durum') }}" :value="$durum" :options="\App\Enums\ContactStatus::options()" :placeholder="__('Tüm mesajlar')" onchange="this.form.submit()" /></form>
        @role('yonetici')<x-ui.button :href="route('admin.subscribers.export')" variant="secondary" size="sm">{{ __('Bülten abonelerini indir (:n)', ['n' => $subscribers]) }}</x-ui.button>@endrole</div>
    <div class="max-w-3xl space-y-3">
        @forelse ($messages as $m)
            <x-ui.card padding="p-4" class="space-y-2"><div class="flex flex-wrap items-center justify-between gap-2"><p class="font-medium">{{ $m->name }} <span class="text-sm font-normal text-muted">· {{ $m->created_at->format('d.m.Y H:i') }}</span></p><x-ui.badge :tone="$m->status->value === 'new' ? 'accent' : 'neutral'">{{ $m->status->label() }}</x-ui.badge></div>
                <p class="text-sm"><a class="text-brand underline" href="mailto:{{ $m->email }}">{{ $m->email }}</a> {{ $m->phone }}</p>@if ($m->subject)<p class="font-medium">{{ $m->subject }}</p>@endif<p class="whitespace-pre-line text-[0.95rem]">{{ $m->message }}</p>
                <form method="POST" action="{{ route('admin.messages.update', $m) }}" class="flex gap-2">@csrf @method('PUT')@foreach (['read' => __('Okundu'), 'replied' => __('Yanıtlandı')] as $st => $label)<x-ui.button type="submit" name="status" value="{{ $st }}" size="sm" variant="secondary">{{ $label }}</x-ui.button>@endforeach</form></x-ui.card>
        @empty<x-ui.empty :title="__('Mesaj yok')" />@endforelse
        {{ $messages->links() }}
    </div>
</x-layouts.admin>
