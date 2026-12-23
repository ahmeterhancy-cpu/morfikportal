@php($current = $user->roles->first()?->name)
@php($isSelf = $user->is(auth()->user()))
<x-layouts.admin :title="$user->name" :subtitle="__('Kayıt :date', ['date' => tr_date($user->created_at)]).($user->last_login_at ? ' · '.__('Son giriş :date', ['date' => tr_date($user->last_login_at)]) : '')">
    <x-slot:actions><x-ui.button :href="route('admin.users.index')" variant="secondary" size="sm">← {{ __('Kullanıcılar') }}</x-ui.button></x-slot:actions>

    @if (session('status'))<x-ui.alert tone="success" class="mb-6">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-6">{{ $errors->first() }}</x-ui.alert>@endif

    {{-- Kısayollar: bu hesabın diğer kayıtları --}}
    <div class="mb-8 flex flex-wrap gap-2">
        @if ($user->orders_count || $user->enrollments_count || $current === 'ogrenci')
            <x-ui.button :href="route('admin.students.show', $user)" variant="secondary" size="sm"><x-layouts.icon name="receipt" class="size-4" />{{ __('Siparişler ve erişimler') }} <span class="text-muted">{{ $user->orders_count }} / {{ $user->enrollments_count }}</span></x-ui.button>
        @endif
        @if ($user->instructorProfile)
            <x-ui.button :href="route('admin.instructors.edit', $user->instructorProfile)" variant="secondary" size="sm"><x-layouts.icon name="user" class="size-4" />{{ __('Eğitmen profili') }}@unless ($user->instructorProfile->is_public) <span class="text-muted">({{ __('yayında değil') }})</span>@endunless</x-ui.button>
        @endif
    </div>

    <x-admin.section icon="user" :title="__('Hesap bilgileri')" :description="__('E-posta giriş için kullanılır. Doğrulanmamış hesaplar satın alma yapamaz.')">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">@csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><x-ui.input name="name" :label="__('Ad soyad')" :value="$user->name" required /></div>
                <x-ui.input name="email" type="email" :label="__('E-posta')" :value="$user->email" required />
                <x-ui.input name="phone" type="tel" :label="__('Telefon')" :value="$user->phone" />
            </div>
            <div class="border-t border-line">
                <x-ui.switch name="email_verified" :checked="(bool) $user->email_verified_at" :description="$user->email_verified_at ? __('Doğrulama: :date', ['date' => tr_date($user->email_verified_at)]) : __('Kullanıcı e-postasındaki bağlantıya henüz tıklamadı.')">{{ __('E-posta doğrulandı') }}</x-ui.switch>
            </div>
            <div class="flex justify-end"><x-ui.button type="submit">{{ __('Kaydet') }}</x-ui.button></div>
        </form>
    </x-admin.section>

    <x-admin.section icon="shield" :title="__('Rol')" :description="__('Eğitmen yapılan hesaba yayında olmayan bir profil açılır; bilgileri Eğitmenler sayfasından tamamlanır. Kursu olan eğitmenin rolü değiştirilemez.')">
        <form method="POST" action="{{ route('admin.users.role', $user) }}">@csrf @method('PUT')
            <fieldset>
                <legend class="sr-only">{{ __('Rol') }}</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($roles as $value => $label)
                        <label class="flex cursor-pointer items-start gap-3 rounded-md border border-line p-3 has-[:checked]:border-brand has-[:checked]:bg-brand-50">
                            <input type="radio" name="role" value="{{ $value }}" @checked($current === $value) class="mt-1 size-4 border-line-strong text-brand focus:ring-brand/30">
                            <span>
                                <span class="block text-sm font-medium">{{ $label }}</span>
                                <span class="block text-xs text-muted">{{ match ($value) { 'ogrenci' => __('Satın alır, eğitimlere katılır.'), 'egitmen' => __('Kendi kurs, etkinlik ve randevularını yönetir.'), 'asistan' => __('Etkinlik, yorum, soru ve mesajlara bakar.'), 'yonetici' => __('Her şeye tam erişim.'), default => '' } }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="mt-4 flex justify-end"><x-ui.button type="submit" variant="secondary">{{ __('Rolü kaydet') }}</x-ui.button></div>
        </form>
    </x-admin.section>

    <x-admin.section icon="settings" :title="__('Parola')" :description="__('Tercihen sıfırlama bağlantısı gönderin; kullanıcı parolasını kendisi belirler. Yeni parola belirlerseniz kullanıcının açık oturumları kapanır.')">
        <form method="POST" action="{{ route('admin.users.reset-link', $user) }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">@csrf
            <span class="text-sm"><span class="font-medium">{{ __('Sıfırlama bağlantısı') }}</span><span class="block text-muted">{{ $user->email }}</span></span>
            <x-ui.button type="submit" variant="secondary"><x-layouts.icon name="mail" class="size-4" />{{ __('Bağlantı gönder') }}</x-ui.button>
        </form>
        <form method="POST" action="{{ route('admin.users.password', $user) }}" class="mt-5 border-t border-line pt-5">@csrf @method('PUT')
            <p class="mb-3 text-sm font-medium">{{ __('Yeni parola belirle') }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="password" type="password" :label="__('Yeni parola')" autocomplete="new-password" :hint="__('En az 8 karakter.')" />
                <x-ui.input name="password_confirmation" type="password" :label="__('Yeni parola (tekrar)')" autocomplete="new-password" />
            </div>
            <div class="mt-4 flex justify-end"><x-ui.button type="submit" variant="secondary">{{ __('Parolayı kaydet') }}</x-ui.button></div>
        </form>
    </x-admin.section>

    @unless ($isSelf)
        <x-admin.section icon="x" :title="__('Hesabı sil')" :description="__('Hesap girişe kapanır ve listelerden kalkar; siparişler, faturalar ve sertifikalar korunur.')">
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__(':name hesabı silinsin mi?', ['name' => $user->name])) }})">@csrf @method('DELETE')
                <span class="text-sm text-muted">@if ($user->taught_courses_count){{ __('Bu eğitmenin :n kursu/etkinliği var; önce başka eğitmene atayın.', ['n' => $user->taught_courses_count]) }}@else{{ __('Bu işlem geri alınamaz (yalnız veritabanından geri getirilebilir).') }}@endif</span>
                <x-ui.button type="submit" variant="danger" :disabled="$user->taught_courses_count > 0">{{ __('Hesabı sil') }}</x-ui.button>
            </form>
        </x-admin.section>
    @endunless
</x-layouts.admin>
