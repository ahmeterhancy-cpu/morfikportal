<x-layouts.panel :title="__('Sertifikalarım')">
    <h1 class="text-3xl">{{ __('Sertifikalarım') }}</h1>
    <div class="mt-6 space-y-4">
        @forelse ($certificates as $c)
            <x-ui.card class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-lg">{{ $c->course->title }}</h2><p class="text-sm text-muted">{{ $c->number }} · {{ tr_date($c->issued_at) }}</p></div>
                <div class="flex gap-2"><x-ui.button :href="url('/panel/sertifikalarim/'.$c->id.'/indir')" size="sm">{{ __('PDF indir') }}</x-ui.button><x-ui.button :href="url('/sertifika-dogrula?kod='.$c->verification_code)" size="sm" variant="secondary" target="_blank">{{ __('Doğrulama') }}</x-ui.button></div></x-ui.card>
        @empty<x-ui.empty :title="__('Henüz sertifikanız yok')" :text="__('Bir eğitimi tamamladığınızda sertifikanız burada görünür.')" />@endforelse
    </div>
</x-layouts.panel>
