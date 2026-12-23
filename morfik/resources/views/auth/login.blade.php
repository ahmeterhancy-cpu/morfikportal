<x-layouts.auth :title="__('Giriş yap')" :heading="__('Giriş yap')">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-ui.input name="email" type="email" :label="__('E-posta')" autocomplete="username" required autofocus />
        <x-ui.input name="password" type="password" :label="__('Parola')" autocomplete="current-password" required />
        <div class="flex items-center justify-between gap-3">
            <x-ui.checkbox name="remember">{{ __('Beni hatırla') }}</x-ui.checkbox>
            <a href="{{ route('password.request') }}" class="text-sm text-brand hover:underline">{{ __('Parolamı unuttum') }}</a>
        </div>
        <x-ui.button type="submit" size="lg" class="w-full">{{ __('Giriş yap') }}</x-ui.button>
    </form>
    <p class="mt-6 text-center text-sm text-muted">{{ __('Hesabınız yok mu?') }} <a href="{{ route('register') }}" class="text-brand underline">{{ __('Kayıt olun') }}</a></p>
</x-layouts.auth>
