@php($decided = request()->cookie('mp_consent') !== null)
<div x-data="{
        show: @js(! $decided), prefs: false, analytics: false, marketing: false,
        async save(a, m) {
            await fetch('{{ url('/cerez-tercihi') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }, body: JSON.stringify({ analytics: a, marketing: m }) });
            this.show = false; this.prefs = false;
        }
    }" x-on:open-cookie-prefs.window="prefs = true" x-cloak>
    @unless ($decided)
    <div x-show="show && !prefs" class="fixed inset-x-3 bottom-20 z-50 mx-auto max-w-2xl rounded-lg border border-line bg-surface p-4 shadow-pop lg:bottom-4" role="dialog" aria-label="{{ __('Çerez bildirimi') }}">
        <p class="text-sm">{{ __('Sitenin çalışması için zorunlu çerezler kullanılır. Analitik ve pazarlama çerezleri yalnızca izin verirseniz yüklenir.') }}
            <a href="{{ url('/yasal/cerez') }}" class="text-brand underline">{{ __('Çerez Politikası') }}</a></p>
        <div class="mt-3 flex flex-wrap gap-2">
            <x-ui.button size="sm" x-on:click="save(true, true)">{{ __('Tümünü kabul et') }}</x-ui.button>
            <x-ui.button size="sm" variant="secondary" x-on:click="save(false, false)">{{ __('Yalnızca zorunlu') }}</x-ui.button>
            <x-ui.button size="sm" variant="ghost" x-on:click="prefs = true">{{ __('Tercihler') }}</x-ui.button>
        </div>
    </div>
    @endunless
    <div x-show="prefs" class="fixed inset-0 z-[60] grid place-items-center p-4" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-ink/50" x-on:click="prefs = false"></div>
        <div class="relative w-full max-w-md rounded-lg bg-surface p-6 shadow-pop">
            <h2 class="text-xl">{{ __('Çerez tercihleri') }}</h2>
            <div class="mt-4 space-y-4 text-sm">
                <label class="flex items-start gap-3"><input type="checkbox" checked disabled class="mt-0.5 size-5 rounded border-line-strong"><span><strong>{{ __('Zorunlu') }}</strong><br><span class="text-muted">{{ __('Oturum ve güvenlik için gerekli, kapatılamaz.') }}</span></span></label>
                <label class="flex items-start gap-3"><input type="checkbox" x-model="analytics" class="mt-0.5 size-5 rounded border-line-strong text-brand"><span><strong>{{ __('Analitik') }}</strong><br><span class="text-muted">{{ __('Ziyaret istatistikleri.') }}</span></span></label>
                <label class="flex items-start gap-3"><input type="checkbox" x-model="marketing" class="mt-0.5 size-5 rounded border-line-strong text-brand"><span><strong>{{ __('Pazarlama') }}</strong><br><span class="text-muted">{{ __('Reklam ve yeniden hedefleme.') }}</span></span></label>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button variant="secondary" size="sm" x-on:click="prefs = false">{{ __('Vazgeç') }}</x-ui.button>
                <x-ui.button size="sm" x-on:click="save(analytics, marketing)">{{ __('Kaydet') }}</x-ui.button>
            </div>
        </div>
    </div>
</div>
