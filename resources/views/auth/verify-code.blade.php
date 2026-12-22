<x-layouts.auth :title="__('E-postanızı doğrulayın')" :heading="__('E-postanızı doğrulayın')" :subheading="__(':email adresine 6 haneli bir kod gönderdik.', ['email' => auth()->user()->email])">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    <form method="POST" action="{{ route('verification.verify') }}" class="space-y-4">
        @csrf
        <x-ui.input name="code" :label="__('Doğrulama kodu')" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="tracking-[0.4em] text-center text-xl" required autofocus />
        <x-ui.button type="submit" size="lg" class="w-full">{{ __('Doğrula') }}</x-ui.button>
    </form>
    <form method="POST" action="{{ route('verification.send') }}" class="mt-4 text-center">
        @csrf
        <button class="text-sm text-brand underline">{{ __('Kodu tekrar gönder') }}</button>
    </form>
    <form method="POST" action="{{ url('/cikis') }}" class="mt-2 text-center">@csrf<button class="text-sm text-muted hover:text-ink">{{ __('Çıkış yap') }}</button></form>
</x-layouts.auth>
