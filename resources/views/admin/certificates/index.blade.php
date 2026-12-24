<x-layouts.admin :title="__('Sertifikalar')">
    @if (auth()->user()->hasRole('yonetici'))
        <x-slot:actions><x-ui.button :href="route('admin.certificate-templates.index')" size="sm" variant="secondary">{{ __('Şablonlar') }}</x-ui.button></x-slot:actions>
    @endif
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <div class="grid max-w-5xl gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            <form method="GET" class="flex gap-2"><div class="flex-1"><x-ui.input name="q" :value="$q" :placeholder="__('Ad, e-posta, numara veya kod')" aria-label="{{ __('Ara') }}" /></div><x-ui.button type="submit" variant="secondary">{{ __('Ara') }}</x-ui.button></form>
            @forelse ($certificates as $c)
                <x-ui.card padding="p-3" class="flex flex-wrap items-center justify-between gap-3 text-sm"><div><p class="font-medium">{{ $c->user->name }} — {{ $c->course->title }}</p><p class="text-muted">{{ $c->number }} · {{ $c->verification_code }} · {{ tr_date($c->issued_at) }}@if ($c->template) · {{ $c->template->name }}@endif</p></div>
                    <div class="flex flex-wrap items-center gap-2"><x-ui.button :href="route('admin.certificates.download', $c)" size="sm" variant="secondary">PDF</x-ui.button>@role('yonetici')<form method="POST" action="{{ route('admin.certificates.regenerate', $c) }}" onsubmit="return confirm('{{ __('PDF güncel şablonla yeniden oluşturulsun mu?') }}')">@csrf<button class="text-brand hover:underline">{{ __('Yeniden oluştur') }}</button></form><form method="POST" action="{{ route('admin.certificates.destroy', $c) }}" onsubmit="return confirm('{{ __('Sertifika iptal edilsin mi?') }}')">@csrf @method('DELETE')<button class="text-danger">{{ __('İptal') }}</button></form>@endrole</div></x-ui.card>
            @empty<x-ui.empty :title="__('Sertifika yok')" />@endforelse
            {{ $certificates->links() }}
        </div>
        <x-ui.card class="h-fit"><h2 class="text-lg">{{ __('Elle sertifika ver') }}</h2>
            <form method="POST" action="{{ route('admin.certificates.store') }}" class="mt-3 space-y-3">@csrf<x-ui.input name="email" type="email" :label="__('Öğrenci e-postası')" required /><x-ui.select name="course_id" :label="__('Eğitim')" :options="$courses" /><x-ui.button type="submit" size="sm">{{ __('Ver') }}</x-ui.button></form></x-ui.card>
    </div>
</x-layouts.admin>
