<x-layouts.site title="Tasarım sistemi">
    <div class="container-page space-y-12 py-12">
        <section>
            <h1 class="text-3xl">Tasarım sistemi</h1>
            <p class="mt-2 text-muted">Yalnız yerel/test ortamında görünür. Token'lar resources/css/app.css içinde.</p>
        </section>
        <section class="space-y-4">
            <h2 class="text-2xl">Renkler</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                @foreach (['paper' => 'bg-paper', 'surface' => 'bg-surface', 'ink' => 'bg-ink', 'muted' => 'bg-muted', 'line' => 'bg-line', 'brand' => 'bg-brand', 'brand-700' => 'bg-brand-700', 'brand-50' => 'bg-brand-50', 'accent' => 'bg-accent', 'accent-50' => 'bg-accent-50', 'success' => 'bg-success', 'warning' => 'bg-warning', 'danger' => 'bg-danger'] as $name => $class)
                    <div><div class="h-14 rounded-md border border-line {{ $class }}"></div><p class="mt-1 text-xs">{{ $name }}</p></div>
                @endforeach
            </div>
        </section>
        <section class="space-y-4">
            <h2 class="text-2xl">Yazı</h2>
            <h1 class="text-4xl">Başlık 1 — serif</h1><h2 class="text-3xl">Başlık 2</h2><h3 class="text-xl">Başlık 3</h3>
            <p>Gövde metni sistem yazı tipiyle yazılır. Türkçe karakterler: ğüşiöçı ĞÜŞİÖÇI.</p>
            <p class="text-sm text-muted">Yardımcı metin</p>
        </section>
        <section class="space-y-4">
            <h2 class="text-2xl">Düğmeler</h2>
            <div class="flex flex-wrap gap-3">
                <x-ui.button>Birincil</x-ui.button><x-ui.button variant="accent">Vurgu</x-ui.button><x-ui.button variant="secondary">İkincil</x-ui.button><x-ui.button variant="ghost">Hayalet</x-ui.button><x-ui.button variant="danger">Sil</x-ui.button><x-ui.button size="sm">Küçük</x-ui.button><x-ui.button size="lg">Büyük</x-ui.button>
            </div>
        </section>
        <section class="grid gap-4 md:grid-cols-2">
            <div class="space-y-4">
                <h2 class="text-2xl">Form</h2>
                <x-ui.input name="ad" label="Ad soyad" hint="Sertifikada bu ad yazılır." />
                <x-ui.select name="il" label="Şehir" :options="['LEF' => 'Lefkoşa', 'GIR' => 'Girne']" placeholder="Seçin" />
                <x-ui.textarea name="mesaj" label="Mesaj" rows="3" />
                <x-ui.checkbox name="onay">KVKK aydınlatma metnini okudum.</x-ui.checkbox>
            </div>
            <div class="space-y-4">
                <h2 class="text-2xl">Bileşenler</h2>
                <div class="flex flex-wrap gap-2"><x-ui.badge>Nötr</x-ui.badge><x-ui.badge tone="brand">Marka</x-ui.badge><x-ui.badge tone="accent">Yeni</x-ui.badge><x-ui.badge tone="success">Ödendi</x-ui.badge><x-ui.badge tone="warning">Bekliyor</x-ui.badge><x-ui.badge tone="danger">İptal</x-ui.badge></div>
                <x-ui.alert tone="info">Bilgilendirme mesajı.</x-ui.alert><x-ui.alert tone="danger">Hata mesajı.</x-ui.alert>
                <x-ui.card><x-ui.price :amount="3999500" :old="4999500" /><div class="mt-3"><x-ui.progress :value="60" /></div></x-ui.card>
                <x-ui.accordion title="Sık sorulan soru" :open="true">Cevap metni burada görünür.</x-ui.accordion>
                <x-ui.button x-data x-on:click="$dispatch('open-modal-demo')" variant="secondary">Modal aç</x-ui.button>
                <x-ui.modal name="demo" title="Örnek pencere">İçerik.</x-ui.modal>
                <x-ui.empty title="Henüz kayıt yok" text="Burada yaptığınız satın alımlar görünür." />
            </div>
        </section>
    </div>
</x-layouts.site>
