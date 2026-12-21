<x-layouts.admin :title="__('Sorular')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <form method="GET" class="mb-4 w-48"><x-ui.select name="durum" aria-label="{{ __('Durum') }}" :value="$durum" :options="\App\Enums\ReviewStatus::options()" onchange="this.form.submit()" /></form>
    <div class="max-w-3xl space-y-3">
        @forelse ($questions as $q)
            <x-ui.card padding="p-4" class="space-y-3"><p class="text-sm text-muted">{{ $q->user->name }} · {{ $q->course->title }}</p><p class="font-medium">{{ $q->body }}</p>
                @foreach ($q->answers as $a)<div class="border-l-2 border-brand pl-3 text-sm">{{ $a->body }} <span class="text-muted">— {{ $a->user->name }}</span></div>@endforeach
                <form method="POST" action="{{ route('admin.questions.answer', $q) }}" class="space-y-2">@csrf<x-ui.textarea name="body" :label="__('Yanıt (yayınlanınca soru da yayına girer)')" rows="2" /><x-ui.button type="submit" size="sm">{{ __('Yanıtla') }}</x-ui.button></form>
                <form method="POST" action="{{ route('admin.questions.update', $q) }}">@csrf @method('PUT')<button name="status" value="rejected" class="text-sm text-danger">{{ __('Reddet') }}</button></form></x-ui.card>
        @empty<x-ui.empty :title="__('Bu durumda soru yok')" />@endforelse
        {{ $questions->links() }}
    </div>
</x-layouts.admin>
