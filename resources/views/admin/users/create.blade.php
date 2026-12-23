<x-layouts.admin :title="__('Yeni kullanıcı')">
    <x-slot:actions><x-ui.button :href="route('admin.users.index')" variant="secondary" size="sm">← {{ __('Kullanıcılar') }}</x-ui.button></x-slot:actions>
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>@endif

    <form method="POST" action="{{ route('admin.users.store') }}">@csrf
        <x-admin.section icon="user" :title="__('Hesap bilgileri')">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><x-ui.input name="name" :label="__('Ad soyad')" required /></div>
                <x-ui.input name="email" type="email" :label="__('E-posta')" required />
                <x-ui.input name="phone" type="tel" :label="__('Telefon')" />
            </div>
        </x-admin.section>

        <x-admin.section icon="shield" :title="__('Rol')">
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($roles as $value => $label)
                    <label class="flex cursor-pointer items-center gap-3 rounded-md border border-line p-3 has-[:checked]:border-brand has-[:checked]:bg-brand-50">
                        <input type="radio" name="role" value="{{ $value }}" @checked(old('role', 'ogrenci') === $value) class="size-4 border-line-strong text-brand focus:ring-brand/30">
                        <span class="text-sm font-medium">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </x-admin.section>

        <x-admin.section icon="settings" :title="__('Parola')" :description="__('Boş bırakılırsa kullanıcıya bağlantı gönderilir.')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="password" type="password" :label="__('Parola')" autocomplete="new-password" />
                <x-ui.input name="password_confirmation" type="password" :label="__('Parola (tekrar)')" autocomplete="new-password" />
            </div>
        </x-admin.section>

        <div class="mt-6 flex justify-end"><x-ui.button type="submit">{{ __('Kullanıcıyı ekle') }}</x-ui.button></div>
    </form>
</x-layouts.admin>
