<x-layouts.panel :title="__('Dosyalarım')">
    <h1 class="text-3xl">{{ __('Dosyalarım') }}</h1>
    <p class="mt-2 max-w-2xl text-muted">{{ __('Satın aldığınız dijital ürünleri istediğiniz zaman tekrar indirebilirsiniz. Bağlantılar size özeldir ve kısa süre geçerlidir; sayfayı yenileyince yenilenir. PDF dosyalarına adınız ve e-postanız işlenir.') }}</p>
    <div class="mt-6 space-y-3">
        @forelse ($rows as $row)
            <x-ui.card class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-4">
                    @if ($row['product']->cover_path)<img src="{{ upload_url($row['product']->cover_path) }}" alt="" class="h-16 w-12 shrink-0 rounded object-cover">@endif
                    <div class="min-w-0">
                        <p class="font-medium">{{ $row['product']->title }}</p>
                        <p class="text-sm text-muted">{{ $row['product']->file_name }}@if ($row['product']->file_size) · {{ number_format($row['product']->file_size / 1048576, 1, ',', '.') }} MB @endif @if ($row['bought_at'])· {{ __(':d tarihinde alındı', ['d' => tr_date($row['bought_at'])]) }}@endif</p>
                    </div>
                </div>
                @if ($row['url'])<x-ui.button :href="$row['url']" size="sm">{{ __('İndir') }}</x-ui.button>
                @else<span class="text-sm text-muted">{{ __('Dosya hazırlanıyor') }}</span>@endif
            </x-ui.card>
        @empty
            <x-ui.empty :title="__('Henüz dijital ürününüz yok')"><x-ui.button :href="url('/magaza')">{{ __('Mağazaya göz at') }}</x-ui.button></x-ui.empty>
        @endforelse
    </div>
</x-layouts.panel>
