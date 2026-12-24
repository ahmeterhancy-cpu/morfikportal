@php($subject = $template->subject ?? $def['subject'])
@php($body = $template->body ?? $def['body'])
@php($action = $template?->action_label ?? $def['action'])
<x-layouts.admin :title="$def['label']" :subtitle="__('E-posta şablonu · :g', ['g' => $def['group']])">
    <x-slot:actions><x-ui.button :href="route('admin.notification-templates.index')" variant="secondary" size="sm">{{ __('Listeye dön') }}</x-ui.button></x-slot:actions>
    @include('admin.content._tabs')
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    <div class="grid gap-6 lg:grid-cols-2"
         x-data="{ s: @js(old('subject', $subject)), b: @js(old('body', $body)), a: @js(old('action_label', $action)), vars: @js($samples + ['ad' => $samples['ad'] ?? 'Ayşe Yılmaz']),
                   fill(t) { return (t || '').replace(/\{([a-z_]+)\}/g, (m, k) => k in this.vars ? this.vars[k] : m) },
                   lines() { return this.fill(this.b).split(/\r?\n/).map(l => l.trim()).filter(l => l !== '') },
                   insert(p) { const el = this.$refs.body; const i = el.selectionStart ?? this.b.length; this.b = this.b.slice(0, i) + p + this.b.slice(i); this.$nextTick(() => { el.focus(); el.selectionStart = el.selectionEnd = i + p.length }) } }">
        <x-admin.section :title="__('Metin')" icon="mail">
            <form method="POST" action="{{ route('admin.notification-templates.update', $key) }}" class="space-y-4">@csrf @method('PUT')
                <div class="divide-y divide-line rounded-md border border-line px-4"><x-ui.switch name="is_active" :checked="$template ? $template->is_active : true">{{ __('Bu metni kullan (kapalıysa varsayılan gider)') }}</x-ui.switch></div>
                <x-ui.input name="subject" :label="__('Konu')" :value="$subject" maxlength="190" required x-model="s" />
                <div>
                    <x-ui.label for="sablon-metin">{{ __('Metin (her satır bir paragraf)') }}</x-ui.label>
                    <textarea id="sablon-metin" name="body" rows="9" maxlength="5000" required x-ref="body" x-model="b" class="block w-full rounded-md border border-line-strong bg-surface px-3.5 py-2.5 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">{{ old('body', $body) }}</textarea>
                    @error('body')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
                @if ($def['action'])<x-ui.input name="action_label" :label="__('Düğme metni')" :value="$action" maxlength="60" x-model="a" />@endif
                <div>
                    <p class="mb-2 text-sm font-medium">{{ __('Yer tutucular') }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($def['vars'] as $name => [$label, $sample])
                            <button type="button" class="inline-flex h-8 items-center gap-1.5 rounded-md border border-line bg-paper px-2 text-xs hover:border-brand" x-on:click="insert('{{ '{'.$name.'}' }}')" title="{{ $label }}"><code class="font-mono text-brand">{{ '{'.$name.'}' }}</code><span class="text-muted max-sm:hidden">{{ $label }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3"><x-ui.button type="submit">{{ __('Kaydet') }}</x-ui.button></div>
            </form>
            @if ($template)
                <form method="POST" action="{{ route('admin.notification-templates.destroy', $key) }}" class="mt-4 border-t border-line pt-4" onsubmit="return confirm(this.dataset.c)" data-c="{{ __('Özel metin silinip varsayılana dönülsün mü?') }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="secondary" size="sm">{{ __('Varsayılana dön') }}</x-ui.button></form>
            @endif
        </x-admin.section>

        <x-admin.section :title="__('Önizleme')" :description="__('örnek verilerle; e-posta gönderilmez')" icon="eye">
            <div class="rounded-md border border-line bg-paper p-4 text-sm">
                <p class="text-xs text-muted">{{ __('Konu') }}</p>
                <p class="font-semibold" x-text="fill(s)">{{ $subject }}</p>
                <div class="mt-4 rounded-md bg-surface p-5">
                    <p class="font-semibold">{{ __('Merhaba :name,', ['name' => $samples['ad'] ?? 'Ayşe Yılmaz']) }}</p>
                    <template x-for="(l, i) in lines()" :key="i"><p class="mt-3" x-text="l"></p></template>
                    @if ($def['action'])<p class="mt-5"><span class="inline-flex h-10 items-center rounded-md bg-ink px-4 text-white" x-text="fill(a)">{{ $action }}</span></p>@endif
                </div>
            </div>
        </x-admin.section>
    </div>
</x-layouts.admin>
