{{-- Yorumlar / Sorular geçişi, durum sekmeleri ve süzgeç --}}
@php($isReviews = $section === 'reviews')
<div class="mb-5 inline-flex rounded-md border border-line bg-surface p-1 shadow-card" role="group" aria-label="{{ __('Bölüm') }}">
    <a href="{{ route('admin.reviews') }}" @if ($isReviews) aria-current="page" @endif @class(['inline-flex h-8 items-center gap-2 rounded px-3 text-sm', 'bg-brand text-white' => $isReviews, 'text-muted hover:text-ink' => ! $isReviews])>{{ __('Yorumlar') }}@if ($pendingReviews)<span @class(['rounded-sm px-1.5 text-xs tabular-nums', 'bg-white/20' => $isReviews, 'bg-accent-50 text-accent' => ! $isReviews])>{{ $pendingReviews }}</span>@endif</a>
    <a href="{{ route('admin.questions') }}" @unless ($isReviews) aria-current="page" @endunless @class(['inline-flex h-8 items-center gap-2 rounded px-3 text-sm', 'bg-brand text-white' => ! $isReviews, 'text-muted hover:text-ink' => $isReviews])>{{ __('Soru-Cevap') }}@if ($pendingQuestions)<span @class(['rounded-sm px-1.5 text-xs tabular-nums', 'bg-white/20' => ! $isReviews, 'bg-accent-50 text-accent' => $isReviews])>{{ $pendingQuestions }}</span>@endif</a>
</div>

@include('admin.community._tabs', ['param' => 'durum', 'current' => $durum, 'counts' => $counts, 'tabs' => [
    'pending' => $isReviews ? __('Onay bekleyen') : __('Yanıt bekleyen'),
    'approved' => __('Yayında'),
    'rejected' => __('Reddedilen'),
    'all' => __('Tümü'),
]])

<form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
    <input type="hidden" name="durum" value="{{ $durum }}">
    <div class="w-full sm:w-64"><x-ui.input name="q" type="search" :value="$q" :placeholder="__('Metin veya öğrenci adı')" aria-label="{{ __('Ara') }}" /></div>
    <div class="w-full sm:w-60"><x-ui.select name="kurs" :value="$kurs" :options="$courses" :placeholder="__('Tüm eğitimler')" aria-label="{{ __('Eğitim') }}" onchange="this.form.submit()" /></div>
    @if ($isReviews)<div class="w-full sm:w-36"><x-ui.select name="puan" :value="$puan" :options="[5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★']" :placeholder="__('Tüm puanlar')" aria-label="{{ __('Puan') }}" onchange="this.form.submit()" /></div>@endif
    <x-ui.button type="submit" variant="secondary">{{ __('Uygula') }}</x-ui.button>
</form>
