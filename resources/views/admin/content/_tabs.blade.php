{{-- Site içeriği ekranları arasında geçiş (yönetim menüsüne ek; menüde olmayan ekranlara da buradan ulaşılır) --}}
@php($tabs = array_filter([
    ['label' => __('Ana sayfa'), 'url' => '/yonetim/ana-sayfa', 'match' => 'yonetim/ana-sayfa*'],
    ['label' => __('Duyurular'), 'url' => '/yonetim/duyurular', 'match' => 'yonetim/duyurular*'],
    ['label' => __('Sayfalar'), 'url' => '/yonetim/sayfalar', 'match' => 'yonetim/sayfalar*'],
    ['label' => __('SSS'), 'url' => '/yonetim/sss', 'match' => 'yonetim/sss*'],
    feature('blog') ? ['label' => __('Blog'), 'url' => '/yonetim/blog', 'match' => 'yonetim/blog*'] : null,
    ['label' => __('Site metinleri'), 'url' => '/yonetim/site-metinleri', 'match' => 'yonetim/site-metinleri*'],
    ['label' => __('E-posta şablonları'), 'url' => '/yonetim/bildirim-sablonlari', 'match' => 'yonetim/bildirim-sablonlari*'],
]))
<nav class="-mx-1 mb-6 flex gap-1 overflow-x-auto border-b border-line px-1" aria-label="{{ __('Site içeriği') }}">
    @foreach ($tabs as $t)
        @php($on = request()->is($t['match']))
        <a href="{{ url($t['url']) }}" @if ($on) aria-current="page" @endif @class(['inline-flex shrink-0 items-center whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand font-medium text-brand' => $on, 'border-transparent text-muted hover:text-ink' => ! $on])>{{ $t['label'] }}</a>
    @endforeach
</nav>
