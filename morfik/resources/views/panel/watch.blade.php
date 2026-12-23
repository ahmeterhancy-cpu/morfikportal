<x-layouts.panel :title="$course->title">
    <div class="flex flex-wrap items-baseline justify-between gap-3">
        <h1 class="text-2xl md:text-3xl">{{ $course->title }}</h1>
        <p class="text-sm text-muted">{{ __(':d / :t ders · %:p', ['d' => $summary['done'], 't' => $summary['total'], 'p' => $summary['percent']]) }}</p>
    </div>
    <div class="mt-3"><x-ui.progress :value="$summary['percent']" /></div>
    @if (session('status'))<x-ui.alert tone="success" class="mt-4">{{ session('status') }}</x-ui.alert>@endif
    @if (session('quiz_failed'))<x-ui.alert tone="warning" class="mt-4">{{ session('quiz_failed') }}</x-ui.alert>@endif

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2">
            @if ($lesson)
                <div class="aspect-video overflow-hidden rounded-lg bg-ink">
                    @if ($embed)
                        <iframe src="{{ $embed }}" class="size-full" allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen loading="lazy" title="{{ $lesson->title }}"></iframe>
                    @else
                        <div class="grid size-full place-items-center p-6 text-center text-sm text-white/80">{{ $lesson->type === 'video' ? __('Video henüz tanımlanmadı.') : __('Bu ders metin/PDF içeriklidir.') }}</div>
                    @endif
                </div>
                <h2 class="mt-4 text-xl">{{ $lesson->title }}</h2>
                @if ($lesson->content)<div class="prose-morfik mt-3">{!! $lesson->content !!}</div>@endif
                @if ($lesson->attachments->isNotEmpty())<ul class="mt-4 space-y-1 text-sm">@foreach ($lesson->attachments as $file)<li>📎 {{ $file->title }}</li>@endforeach</ul>@endif
                <div class="mt-5 flex flex-wrap gap-3">
                    <form method="POST" action="{{ url('/panel/dersler/'.$lesson->id.'/tamamla') }}">@csrf
                        @if (in_array($lesson->id, $done, true))<x-ui.button type="button" variant="secondary" disabled>{{ __('Tamamlandı ✓') }}</x-ui.button>@else<x-ui.button type="submit">{{ __('Dersi tamamla') }}</x-ui.button>@endif
                    </form>
                    @php($idx = $lessons->search(fn ($l) => $l->id === $lesson->id))
                    @if ($lessons->get($idx + 1))<x-ui.button :href="url('/panel/egitimlerim/'.$course->slug.'/izle?ders='.$lessons[$idx + 1]->id)" variant="secondary">{{ __('Sonraki ders') }} →</x-ui.button>@endif
                </div>
            @else
                <x-ui.empty :title="__('Bu eğitimde henüz ders yok')" />
            @endif

            @foreach ($course->quizzes as $quiz)
                <x-ui.card class="mt-8">
                    <h2 class="text-xl">{{ $quiz->title }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('Geçme notu: %:n', ['n' => $quiz->pass_score]) }}@if (($attempts[$quiz->id] ?? collect())->isNotEmpty()) · {{ __('Son sonuç: %:s', ['s' => $attempts[$quiz->id]->first()->score]) }} @if ($attempts[$quiz->id]->contains('passed', true))<x-ui.badge tone="success">{{ __('Geçildi') }}</x-ui.badge>@endif @endif</p>
                    <form method="POST" action="{{ url('/panel/sinavlar/'.$quiz->id) }}" class="mt-4 space-y-5">
                        @csrf
                        @foreach ($quiz->questions as $q)
                            <fieldset><legend class="font-medium">{{ $loop->iteration }}. {{ $q->body }}</legend>
                                @foreach ($q->options as $option)<label class="mt-2 flex items-center gap-3 text-[0.95rem]"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $option->id }}" class="size-4"> {{ $option->body }}</label>@endforeach
                            </fieldset>
                        @endforeach
                        <x-ui.button type="submit">{{ __('Sınavı gönder') }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endforeach

            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <x-ui.card><h2 class="text-lg">{{ __('Bu eğitimi puanlayın') }}</h2>
                    <form method="POST" action="{{ url('/panel/egitimlerim/'.$course->id.'/yorum') }}" class="mt-3 space-y-3">@csrf
                        <x-ui.select name="rating" :label="__('Puan')" :options="[5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★']" />
                        <x-ui.textarea name="body" :label="__('Yorumunuz')" rows="3" /><x-ui.button type="submit" size="sm">{{ __('Gönder') }}</x-ui.button></form></x-ui.card>
                <x-ui.card><h2 class="text-lg">{{ __('Eğitmene soru sorun') }}</h2>
                    <form method="POST" action="{{ url('/panel/egitimlerim/'.$course->id.'/soru') }}" class="mt-3 space-y-3">@csrf
                        @if ($lesson)<input type="hidden" name="lesson_id" value="{{ $lesson->id }}">@endif
                        <x-ui.textarea name="body" :label="__('Sorunuz')" rows="3" /><x-ui.button type="submit" size="sm">{{ __('Gönder') }}</x-ui.button></form></x-ui.card>
            </div>
        </div>
        <aside>
            <x-ui.card padding="p-0" class="overflow-hidden">
                @foreach ($course->sections as $section)
                    <p class="border-b border-line bg-paper px-4 py-2 text-sm font-semibold">{{ $section->title }}</p>
                    @foreach ($section->lessons as $l)
                        <a href="{{ url('/panel/egitimlerim/'.$course->slug.'/izle?ders='.$l->id) }}" @class(['flex items-center gap-3 border-b border-line px-4 py-3 text-sm hover:bg-brand-50', 'bg-brand-50 font-medium' => $lesson && $l->id === $lesson->id])>
                            <span class="grid size-5 shrink-0 place-items-center rounded-full border {{ in_array($l->id, $done, true) ? 'border-success bg-success text-white' : 'border-line-strong' }}">@if (in_array($l->id, $done, true))<svg class="size-3" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 6l3 3 5-6"/></svg>@endif</span>
                            <span>{{ $l->title }}</span>
                        </a>
                    @endforeach
                @endforeach
            </x-ui.card>
        </aside>
    </div>
</x-layouts.panel>
