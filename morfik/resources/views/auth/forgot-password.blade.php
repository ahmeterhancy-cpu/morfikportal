<x-layouts.auth :title="__('Parolamı unuttum')" :heading="__('Parolamı unuttum')" :subheading="__('E-posta adresinizi yazın, parola sıfırlama bağlantısı gönderelim.')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-ui.input name="email" type="email" :label="__('E-posta')" required autofocus />
        <x-ui.button type="submit" size="lg" class="w-full">{{ __('Bağlantı gönder') }}</x-ui.button>
    </form>
    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="text-brand underline">{{ __('Girişe dön') }}</a></p>
</x-layouts.auth>
