<x-layouts.panel :title="__('Eğitimlerim')">
    <h1 class="text-3xl">{{ __('Eğitimlerim') }}</h1>
    <div class="mt-6">
        @if ($courses->isEmpty())
            <x-ui.empty :title="__('Henüz eğitiminiz yok')" :text="__('Satın aldığınız eğitimler burada görünür.')"><x-ui.button :href="url('/egitimler')">{{ __('Eğitimleri keşfet') }}</x-ui.button></x-ui.empty>
        @else
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($courses as $course)
                    @php($resume = $course->resume_lesson_id && $course->progress['percent'] < 100)
                    @php($href = route('panel.watch', $course->slug).($resume ? '?ders='.$course->resume_lesson_id : ''))
                    <x-ui.card :href="$href" padding="p-0" class="overflow-hidden">
                        <x-site.cover :course="$course" />
                        <div class="space-y-3 p-4">
                            <h2 class="text-lg leading-snug">{{ $course->title }}</h2>
                            <x-ui.progress :value="$course->progress['percent']" />
                            <p class="text-sm text-muted">{{ __(':d / :t ders · %:p', ['d' => $course->progress['done'], 't' => $course->progress['total'], 'p' => $course->progress['percent']]) }}@if ($course->remaining_seconds > 0 && $course->progress['percent'] < 100) · {{ __(':m dk kaldı', ['m' => (int) ceil($course->remaining_seconds / 60)]) }}@endif</p>
                            @if (($mc = ($meetings[$course->id] ?? collect()))->isNotEmpty())<p class="text-sm text-muted">{{ __('Birebir görüşme: :r / :t hak kaldı', ['r' => $mc->sum(fn ($c) => $c->isUsable() ? $c->remaining : 0), 't' => $mc->sum('total')]) }}</p>@endif
                            <p class="text-sm font-medium text-brand">{{ $course->progress['percent'] >= 100 ? __('Tekrar izle') : ($resume ? __('Kaldığın yerden devam') : __('Başla')) }} →</p>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.panel>
