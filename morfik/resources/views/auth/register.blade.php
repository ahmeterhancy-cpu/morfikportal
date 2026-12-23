<x-layouts.auth wide :title="__('Kayıt ol')" :heading="__('Kayıt ol')" :subheading="__('Satın alımlarınız ve eğitimleriniz bu hesapta saklanır.')">
    @if (! \App\Support\Legal::registrationOpen())
        <x-ui.alert tone="warning">{{ __('Kayıt şu an kapalı. Lütfen daha sonra tekrar deneyin.') }}</x-ui.alert>
    @else
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2"><x-ui.input name="name" :label="__('Ad soyad')" autocomplete="name" required autofocus />
            <x-ui.input name="email" type="email" :label="__('E-posta')" autocomplete="email" required /></div>
            <x-ui.input name="phone" type="tel" :label="__('Telefon (isteğe bağlı)')" autocomplete="tel" />
            <x-ui.input name="password" type="password" :label="__('Parola')" :hint="__('En az 8 karakter, harf ve rakam içermeli.')" autocomplete="new-password" required />
            <x-ui.input name="password_confirmation" type="password" :label="__('Parola (tekrar)')" autocomplete="new-password" required />
            <x-ui.checkbox name="kvkk"><a href="{{ url('/yasal/kvkk') }}" target="_blank" class="underline">{{ __('KVKK Aydınlatma Metni') }}</a>{{ __('’ni okudum ve anladım.') }}</x-ui.checkbox>
            <x-ui.checkbox name="etk">{{ __('Kampanya ve duyurulardan e-posta/WhatsApp ile haberdar olmak istiyorum. (isteğe bağlı)') }}</x-ui.checkbox>
            <x-ui.button type="submit" size="lg" class="w-full">{{ __('Kayıt ol') }}</x-ui.button>
        </form>
    @endif
    <p class="mt-6 text-center text-sm text-muted">{{ __('Zaten hesabınız var mı?') }} <a href="{{ route('login') }}" class="text-brand underline">{{ __('Giriş yapın') }}</a></p>
</x-layouts.auth>
