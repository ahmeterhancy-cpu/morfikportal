<x-layouts.admin :title="$message->subject ?: __('İletişim mesajı')" :subtitle="$message->name.' · '.$message->created_at->format('d.m.Y H:i')">
    <x-slot:actions><x-ui.button :href="route('admin.messages')" variant="ghost" size="sm">{{ __('Gelen kutusu') }}</x-ui.button></x-slot:actions>
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <x-admin.section :title="__('Mesaj')" icon="mail">
                <p class="whitespace-pre-line break-words text-[0.95rem]">{{ $message->message }}</p>
            </x-admin.section>

            @if ($message->reply_body)
                <x-admin.section :title="__('Gönderilen yanıt')" icon="check" :description="$message->replied_at?->format('d.m.Y H:i').($message->replier ? ' · '.$message->replier->name : '')">
                    <p class="whitespace-pre-line break-words text-[0.95rem]">{{ $message->reply_body }}</p>
                </x-admin.section>
            @endif

            <x-admin.section :title="$message->reply_body ? __('Yeniden yanıtla') : __('E-postayla yanıtla')" icon="inbox">
                <form method="POST" action="{{ route('admin.messages.reply', $message) }}" class="space-y-3">
                    @csrf
                    <x-ui.textarea name="body" rows="6" :label="__('Alıcı: :e', ['e' => $message->email])" required />
                    <x-ui.button type="submit">{{ __('Yanıtı gönder') }}</x-ui.button>
                </form>
            </x-admin.section>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.section :title="__('Gönderen')" icon="user">
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-muted">{{ __('Ad soyad') }}</dt><dd>{{ $message->name }}</dd></div>
                    <div><dt class="text-muted">{{ __('E-posta') }}</dt><dd class="break-all"><a class="text-brand underline" href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd></div>
                    @if ($message->phone)<div><dt class="text-muted">{{ __('Telefon') }}</dt><dd><a class="text-brand underline" href="tel:{{ $message->phone }}">{{ $message->phone }}</a></dd></div>@endif
                    @if ($account)
                        <div><dt class="text-muted">{{ __('Hesap') }}</dt><dd>
                            @if ($account->hasRole('ogrenci') && auth()->user()->hasRole('yonetici'))
                                <a class="text-brand underline" href="{{ route('admin.students.show', $account) }}">{{ $account->name }}</a>
                            @else
                                {{ $account->name }}
                            @endif
                        </dd></div>
                    @endif
                </dl>
            </x-admin.section>
            <x-admin.section :title="__('Durum')" icon="toggle">
                <form method="POST" action="{{ route('admin.messages.update', $message) }}" class="space-y-3">
                    @csrf @method('PUT')
                    <x-ui.select name="status" :value="$message->status->value" :options="\App\Enums\ContactStatus::options()" aria-label="{{ __('Durum') }}" />
                    <x-ui.button type="submit" size="sm" variant="secondary">{{ __('Kaydet') }}</x-ui.button>
                </form>
                @role('yonetici')
                    <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" class="mt-4 border-t border-line pt-4" onsubmit="return confirm(@js(__('Mesaj kalıcı olarak silinsin mi?')))">@csrf @method('DELETE')<button class="text-sm text-danger hover:underline">{{ __('Mesajı sil') }}</button></form>
                @endrole
            </x-admin.section>
        </div>
    </div>
</x-layouts.admin>
