<x-layouts.auth :title="__('Yeni parola')" :heading="__('Yeni parola belirleyin')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.input name="email" type="email" :label="__('E-posta')" :value="$request->email" required />
        <x-ui.input name="password" type="password" :label="__('Yeni parola')" :hint="__('En az 8 karakter, harf ve rakam içermeli.')" required />
        <x-ui.input name="password_confirmation" type="password" :label="__('Yeni parola (tekrar)')" required />
        <x-ui.button type="submit" size="lg" class="w-full">{{ __('Parolayı değiştir') }}</x-ui.button>
    </form>
</x-layouts.auth>
