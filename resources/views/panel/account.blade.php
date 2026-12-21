<x-layouts.panel :title="__('Hesabım')">
    <h1 class="text-3xl">{{ __('Hesabım') }}</h1>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <h2 class="text-xl">{{ __('Profil') }}</h2>
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <x-ui.input name="name" :label="__('Ad soyad')" :value="$user->name" required />
                <x-ui.input name="email" type="email" :label="__('E-posta')" :value="$user->email" :hint="__('E-postayı değiştirirseniz yeniden doğrulamanız gerekir.')" required />
                <x-ui.input name="phone" type="tel" :label="__('Telefon')" :value="$user->phone" />
                <x-ui.button type="submit">{{ __('Kaydet') }}</x-ui.button>
            </form>
        </x-ui.card>
        <x-ui.card>
            <h2 class="text-xl">{{ __('Parola') }}</h2>
            <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <x-ui.input name="current_password" type="password" :label="__('Mevcut parola')" autocomplete="current-password" required />
                <x-ui.input name="password" type="password" :label="__('Yeni parola')" autocomplete="new-password" required />
                <x-ui.input name="password_confirmation" type="password" :label="__('Yeni parola (tekrar)')" autocomplete="new-password" required />
                <x-ui.button type="submit">{{ __('Parolayı değiştir') }}</x-ui.button>
            </form>
        </x-ui.card>
        <x-ui.card class="lg:col-span-2">
            <h2 class="text-xl">{{ __('İzinler') }}</h2>
            <form method="POST" action="{{ route('panel.consents') }}" class="mt-4 space-y-4">
                @csrf
                <x-ui.checkbox name="etk" :checked="$etk">{{ __('Kampanya ve duyurulardan e-posta/WhatsApp ile haberdar olmak istiyorum.') }}</x-ui.checkbox>
                <x-ui.button type="submit" variant="secondary">{{ __('Tercihi kaydet') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.panel>
