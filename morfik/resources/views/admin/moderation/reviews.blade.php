@php($tones = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'neutral'])
<x-layouts.admin :title="__('Yorumlar & Soru-Cevap')" :subtitle="__('Öğrenci yorumlarını onaylayın, soruları yanıtlayın')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    @include('admin.moderation._header', ['section' => 'reviews'])

    <div class="mt-5" x-data="{ selected: [], ids: @js($reviews->pluck('id')->map(fn ($id) => (string) $id)->values()) }">
        @if ($reviews->isNotEmpty())@include('admin.moderation._bulk', ['action' => route('admin.reviews.bulk')])@endif
        <div class="space-y-3">
            @forelse ($reviews as $r)
                <article class="rounded-lg border border-line bg-surface p-4 shadow-card">
                    <div class="flex gap-3">
                        <input type="checkbox" value="{{ $r->id }}" x-model="selected" class="mt-1 size-5 shrink-0 rounded border-line-strong text-brand" aria-label="{{ __('Seç: :n', ['n' => $r->user?->name]) }}">
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="min-w-0 font-medium">{{ $r->user?->name }} <span class="text-sm font-normal text-muted">· {{ $r->course?->title }} · {{ $r->created_at->format('d.m.Y H:i') }}</span></p>
                                <span class="flex items-center gap-2"><span class="text-accent" aria-label="{{ __(':n yıldız', ['n' => $r->rating]) }}">{{ str_repeat('★', $r->rating) }}<span class="text-line-strong">{{ str_repeat('★', 5 - $r->rating) }}</span></span><x-ui.badge :tone="$tones[$r->status->value] ?? 'neutral'">{{ $r->status->label() }}</x-ui.badge></span>
                            </div>
                            @if ($r->body)<p class="whitespace-pre-line break-words text-[0.95rem]">{{ $r->body }}</p>@else<p class="text-sm text-muted">{{ __('Yalnız puan verildi.') }}</p>@endif
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('admin.reviews.update', $r) }}" class="flex gap-2">@csrf @method('PUT')
                                    @if ($r->status->value !== 'approved')<x-ui.button type="submit" name="status" value="approved" size="sm">{{ __('Onayla') }}</x-ui.button>@endif
                                    @if ($r->status->value !== 'rejected')<x-ui.button type="submit" name="status" value="rejected" size="sm" variant="secondary">{{ __('Reddet') }}</x-ui.button>@endif
                                </form>
                                @if ($r->status->value === 'approved' && auth()->user()->hasRole('yonetici'))<form method="POST" action="{{ route('admin.reviews.home', $r) }}">@csrf @method('PUT')<input type="hidden" name="show_on_home" value="{{ $r->show_on_home ? 0 : 1 }}"><x-ui.button type="submit" size="sm" :variant="$r->show_on_home ? 'primary' : 'secondary'" aria-pressed="{{ $r->show_on_home ? 'true' : 'false' }}">{{ $r->show_on_home ? __('Ana sayfada ✓') : __('Ana sayfada göster') }}</x-ui.button></form>@endif
                                @if ($canDelete)<form method="POST" action="{{ route('admin.reviews.destroy', $r) }}" onsubmit="return confirm(@js(__('Yorum silinsin mi?')))">@csrf @method('DELETE')<button class="px-2 text-sm text-danger hover:underline">{{ __('Sil') }}</button></form>@endif
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <x-ui.empty :title="__('Bu süzgeçte yorum yok')" />
            @endforelse
        </div>
    </div>
    <div class="mt-6">{{ $reviews->links() }}</div>
</x-layouts.admin>
