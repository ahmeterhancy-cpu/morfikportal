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
        <x-ui.card class="lg:col-span-2" id="hesap-kapatma">
            <h2 class="text-xl">{{ __('Hesabı kapat') }}</h2>
            @if ($user->deletion_requested_at)
                <x-ui.alert tone="warning" class="mt-4">{{ __('Hesap kapatma talebiniz :d tarihinde alındı ve inceleniyor.', ['d' => $user->deletion_requested_at->format('d.m.Y H:i')]) }}</x-ui.alert>
                <form method="POST" action="{{ route('panel.account.deletion.cancel') }}" class="mt-4">@csrf @method('DELETE')<x-ui.button type="submit" variant="secondary">{{ __('Talebi geri çek') }}</x-ui.button></form>
            @else
                <p class="mt-2 text-sm text-muted">{{ __('Onaylandığında kişisel verileriniz silinir ve eğitimlerinize erişiminiz sona erer. Sipariş ve fatura kayıtları yasal süre boyunca saklanır.') }}</p>
                <div x-data="{ open: @js($errors->hasAny(['password', 'confirm', 'reason'])) }" class="mt-4">
                    <x-ui.button type="button" variant="secondary" x-show="!open" x-on:click="open = true">{{ __('Hesap kapatma talebi oluştur') }}</x-ui.button>
                    <form method="POST" action="{{ route('panel.account.deletion') }}" class="max-w-lg space-y-4" x-show="open" x-cloak>
                        @csrf
                        <x-ui.textarea name="reason" :label="__('Neden (isteğe bağlı)')" rows="2" />
                        <x-ui.input name="password" type="password" :label="__('Parolanız')" autocomplete="current-password" required />
                        <x-ui.checkbox name="confirm" required>{{ __('Hesabımın kapatılmasını ve kişisel verilerimin silinmesini istiyorum.') }}</x-ui.checkbox>
                        <x-ui.button type="submit" variant="danger">{{ __('Talebi gönder') }}</x-ui.button>
                    </form>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.panel>
