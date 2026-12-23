<x-layouts.panel :title="__('Eğitimlerim')">
    <h1 class="text-3xl">{{ __('Eğitimlerim') }}</h1>
    <div class="mt-6">
        @if ($courses->isEmpty())
            <x-ui.empty :title="__('Henüz eğitiminiz yok')" :text="__('Satın aldığınız eğitimler burada görünür.')"><x-ui.button :href="url('/egitimler')">{{ __('Eğitimleri keşfet') }}</x-ui.button></x-ui.empty>
        @else
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($courses as $course)
                    <x-ui.card :href="url('/panel/egitimlerim/'.$course->slug.'/izle')" padding="p-0" class="overflow-hidden">
                        <x-site.cover :course="$course" />
                        <div class="space-y-3 p-4"><h2 class="text-lg leading-snug">{{ $course->title }}</h2><x-ui.progress :value="$course->progress['percent']" /><p class="text-sm text-muted">{{ __(':d / :t ders · %:p', ['d' => $course->progress['done'], 't' => $course->progress['total'], 'p' => $course->progress['percent']]) }}</p></div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.panel>
