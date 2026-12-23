@php
    $title = $mine ? __('Profilim') : ($profile ? $user->name : __('Yeni eğitmen'));
    $action = $mine ? route('admin.instructors.mine.update') : ($profile ? route('admin.instructors.update', $profile) : route('admin.instructors.store'));
@endphp
<x-layouts.admin :title="$title">
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('error'))<x-ui.alert tone="danger" class="mb-4">{{ session('error') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif
    <form method="POST" enctype="multipart/form-data" action="{{ $action }}" class="max-w-3xl space-y-6">
        @csrf @if ($profile) @method('PUT') @endif
        @if ($mine)<p class="text-sm text-muted">{{ $profile->is_public ? __('Profiliniz yayında.') : __('Profiliniz henüz yayında değil; yönetici onayladığında Eğitmenler sayfasında görünür.') }} @if ($profile->is_public)<a class="text-brand underline" href="{{ url('/egitmenler/'.$profile->slug) }}">{{ __('Sayfayı gör') }}</a>@endif</p>@endif
        <x-ui.card>
            <h2 class="text-lg">{{ __('Kişisel bilgiler') }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @if (! $mine)
                    <x-ui.input name="name" :label="__('Ad soyad')" :value="old('name', $user?->name)" required />
                    <x-ui.input name="email" type="email" :label="__('E-posta')" :value="old('email', $user?->email)" required />
                @endif
                <div class="sm:col-span-2"><x-ui.input name="headline" :label="__('Unvan / kısa tanıtım')" :value="old('headline', $profile?->headline)" placeholder="Klinik psikolog, yazar" /></div>
                <div class="sm:col-span-2"><x-ui.input name="specialties" :label="__('Uzmanlık alanları (virgülle ayırın)')" :value="old('specialties', $profile?->specialties)" placeholder="Stres yönetimi, Mindfulness, Zaman yönetimi" /></div>
                <div class="sm:col-span-2"><x-ui.textarea name="bio" :label="__('Biyografi (paragraflar arasında boş satır; ara başlık için satır başına ## , kalın için **metin**)')" rows="9">{{ old('bio', $profile?->bio) }}</x-ui.textarea></div>
            </div>
        </x-ui.card>
        <x-ui.card>
            <h2 class="text-lg">{{ __('Fotoğraf') }}</h2>
            <div class="mt-4 flex items-center gap-5">
                @if ($profile)<x-site.avatar :profile="$profile" class="size-24 shrink-0 rounded-full text-2xl" />@endif
                <div class="space-y-2"><label class="block text-sm font-medium">{{ __('Dikey veya kare portre (en fazla 5 MB)') }}<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full text-sm"></label>
                    @if ($profile?->photo_path)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_photo" value="1" class="size-4 rounded border-line-strong"> {{ __('Mevcut fotoğrafı kaldır') }}</label>@endif</div>
            </div>
        </x-ui.card>
        <x-ui.card>
            <h2 class="text-lg">{{ __('Bağlantılar') }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach (['website' => __('Web sitesi'), 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $f => $label)
                    <x-ui.input :name="$f" type="url" :label="$label" :value="old($f, $profile?->{$f})" placeholder="https://" />
                @endforeach
            </div>
        </x-ui.card>
        @if (! $mine && $profile)
            <x-ui.card>
                <h2 class="text-lg">{{ __('Yayın') }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $profile->is_public)) class="size-4 rounded border-line-strong"> {{ __('Eğitmenler sayfasında yayınla') }}</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $profile->is_featured)) class="size-4 rounded border-line-strong"> {{ __('Öne çıkar') }}</label>
                    <x-ui.input name="sort_order" type="number" :label="__('Sıra')" :value="old('sort_order', $profile->sort_order)" />
                </div>
            </x-ui.card>
        @endif
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.button type="submit">{{ $profile ? __('Kaydet') : __('Eğitmeni ekle') }}</x-ui.button>
            @if (! $mine && $profile)<a href="{{ route('admin.instructors.index') }}" class="text-sm text-muted underline">{{ __('Listeye dön') }}</a>@endif
        </div>
    </form>
    @if (! $mine && $profile)
        <form method="POST" action="{{ route('admin.instructors.destroy', $profile) }}" class="mt-6 max-w-3xl" onsubmit="return confirm('{{ __('Eğitmen yetkisi kaldırılsın mı? Hesap silinmez.') }}')">@csrf @method('DELETE')
            <x-ui.button type="submit" variant="danger" size="sm">{{ __('Eğitmen yetkisini kaldır') }}</x-ui.button></form>
    @endif
</x-layouts.admin>
