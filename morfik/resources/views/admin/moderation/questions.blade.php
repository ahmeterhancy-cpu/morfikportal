@php($tones = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'neutral'])
<x-layouts.admin :title="__('Yorumlar & Soru-Cevap')" :subtitle="__('Öğrenci yorumlarını onaylayın, soruları yanıtlayın')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    @include('admin.moderation._header', ['section' => 'questions', 'puan' => null])

    <div class="mt-5" x-data="{ selected: [], ids: @js($questions->pluck('id')->map(fn ($id) => (string) $id)->values()) }">
        @if ($questions->isNotEmpty())@include('admin.moderation._bulk', ['action' => route('admin.questions.bulk')])@endif
        <div class="space-y-3">
            @forelse ($questions as $q)
                <article class="rounded-lg border border-line bg-surface p-4 shadow-card">
                    <div class="flex gap-3">
                        <input type="checkbox" value="{{ $q->id }}" x-model="selected" class="mt-1 size-5 shrink-0 rounded border-line-strong text-brand" aria-label="{{ __('Seç: :n', ['n' => $q->user?->name]) }}">
                        <div class="min-w-0 flex-1 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="min-w-0 text-sm text-muted"><span class="font-medium text-ink">{{ $q->user?->name }}</span> · {{ $q->course?->title }}@if ($q->lesson) · {{ $q->lesson->title }}@endif · {{ $q->created_at->format('d.m.Y H:i') }}</p>
                                <x-ui.badge :tone="$tones[$q->status->value] ?? 'neutral'">{{ $q->status->value === 'pending' ? __('Yanıt bekliyor') : $q->status->label() }}</x-ui.badge>
                            </div>
                            <p class="whitespace-pre-line break-words font-medium">{{ $q->body }}</p>
                            @foreach ($q->answers as $a)
                                <div class="flex items-start justify-between gap-3 border-l-2 border-brand pl-3 text-sm">
                                    <p class="min-w-0 whitespace-pre-line break-words">{{ $a->body }} <span class="text-muted">— {{ $a->user?->name }} · {{ $a->created_at->format('d.m.Y H:i') }}</span></p>
                                    @if ($canDelete || $a->user_id === auth()->id())<form method="POST" action="{{ route('admin.answers.destroy', $a) }}" onsubmit="return confirm(@js(__('Yanıt silinsin mi?')))">@csrf @method('DELETE')<button class="shrink-0 text-xs text-danger hover:underline">{{ __('Sil') }}</button></form>@endif
                                </div>
                            @endforeach
                            <form method="POST" action="{{ route('admin.questions.answer', $q) }}" class="space-y-2">@csrf
                                <x-ui.textarea name="body" rows="2" aria-label="{{ __('Yanıt') }}" :placeholder="$q->answers->isEmpty() ? __('Yanıtınızı yazın') : __('Ek yanıt yazın')" />
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.button type="submit" size="sm">{{ __('Yanıtla ve yayınla') }}</x-ui.button>
                                    @if ($q->status->value !== 'rejected')<x-ui.button type="submit" size="sm" variant="secondary" form="q-reject-{{ $q->id }}">{{ __('Reddet') }}</x-ui.button>@endif
                                    @if ($canDelete)<x-ui.button type="submit" size="sm" variant="ghost" form="q-delete-{{ $q->id }}" class="text-danger">{{ __('Sil') }}</x-ui.button>@endif
                                </div>
                            </form>
                            <form id="q-reject-{{ $q->id }}" method="POST" action="{{ route('admin.questions.update', $q) }}" class="hidden">@csrf @method('PUT')<input type="hidden" name="status" value="rejected"></form>
                            @if ($canDelete)<form id="q-delete-{{ $q->id }}" method="POST" action="{{ route('admin.questions.destroy', $q) }}" class="hidden" onsubmit="return confirm(@js(__('Soru silinsin mi?')))">@csrf @method('DELETE')</form>@endif
                        </div>
                    </div>
                </article>
            @empty
                <x-ui.empty :title="__('Bu süzgeçte soru yok')" />
            @endforelse
        </div>
    </div>
    <div class="mt-6">{{ $questions->links() }}</div>
</x-layouts.admin>
