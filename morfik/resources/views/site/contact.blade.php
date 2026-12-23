<x-layouts.site :title="__('İletişim')">
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('İletişim') => null]" />
        <h1 class="mt-4 text-3xl md:text-4xl">{{ __('İletişim') }}</h1>
        <div class="mt-8 grid gap-10 lg:grid-cols-3">
            <form method="POST" action="{{ url('/iletisim') }}" class="space-y-4 lg:col-span-2">
                @csrf
                @if (session('status'))<x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>@endif
                <div class="grid gap-4 sm:grid-cols-2"><x-ui.input name="name" :label="__('Ad soyad')" required /><x-ui.input name="email" type="email" :label="__('E-posta')" required /></div>
                <div class="grid gap-4 sm:grid-cols-2"><x-ui.input name="phone" :label="__('Telefon')" /><x-ui.input name="subject" :label="__('Konu')" /></div>
                <x-ui.textarea name="message" :label="__('Mesajınız')" required />
                <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <x-ui.checkbox name="kvkk"><a href="{{ url('/yasal/kvkk') }}" class="underline" target="_blank">{{ __('KVKK Aydınlatma Metni') }}</a>{{ __('’ni okudum, kişisel verilerimin işlenmesini kabul ediyorum.') }}</x-ui.checkbox>
                <x-ui.button type="submit">{{ __('Gönder') }}</x-ui.button>
            </form>
            <aside class="space-y-3 text-[0.95rem]">
                <p class="font-medium">{{ setting('company.title') }}</p>
                @if (setting('contact.address'))<p class="text-muted">{{ setting('contact.address') }}</p>@endif
                @if (setting('contact.phone'))<p>{{ setting('contact.phone') }}</p>@endif
                @if (setting('contact.email'))<p><a class="text-brand underline" href="mailto:{{ setting('contact.email') }}">{{ setting('contact.email') }}</a></p>@endif
            </aside>
        </div>
    </div>
</x-layouts.site>
