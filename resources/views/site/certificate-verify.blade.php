<x-layouts.site :title="__('Sertifika doğrulama')" :noindex="true">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Sertifika doğrulama') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('Sertifika doğrulama') }}</h1>
        <form method="GET" class="mt-6 flex max-w-lg flex-col gap-3 sm:flex-row">
            <div class="flex-1"><x-ui.input name="kod" :value="$code" :placeholder="__('Doğrulama kodu')" aria-label="{{ __('Doğrulama kodu') }}" /></div>
            <x-ui.button type="submit">{{ __('Doğrula') }}</x-ui.button>
        </form>
        @if ($code !== '')
            <div class="mt-6 max-w-lg">
                @if ($certificate)
                    <x-ui.alert tone="success"><p class="font-medium">{{ __('Sertifika geçerli.') }}</p><p class="mt-1">{{ $certificate->user->name }} · {{ $certificate->course->title }}</p><p>{{ __('No: :n · Tarih: :d', ['n' => $certificate->number, 'd' => tr_date($certificate->issued_at)]) }}</p></x-ui.alert>
                @else
                    <x-ui.alert tone="danger">{{ __('Bu koda ait sertifika bulunamadı.') }}</x-ui.alert>
                @endif
            </div>
        @endif
    </div>
</x-layouts.site>
