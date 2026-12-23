{{-- Kurs/etkinlik sayfası: tanıtım videosu (yoksa kapak) + kazanımlar --}}
@if ($embed = $course->introEmbedUrl())
    <div class="mt-6 aspect-video overflow-hidden rounded-lg bg-ink">
        <iframe src="{{ $embed }}" title="{{ __('Tanıtım videosu: :t', ['t' => $course->title]) }}" class="size-full" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </div>
@else
    <x-site.cover :course="$course" class="mt-6 rounded-lg" />
@endif

@if ($course->outcomes)
    <section class="mt-10 rounded-lg border border-line bg-surface p-5 sm:p-6">
        <h2 class="text-2xl">{{ __('Neler öğreneceksiniz') }}</h2>
        <ul class="mt-4 grid gap-x-5 gap-y-2.5 sm:grid-cols-2">
            @foreach ($course->outcomes as $item)<li class="flex gap-2.5 text-[0.95rem]"><span class="mt-0.5 shrink-0 text-success" aria-hidden="true">✓</span><span class="min-w-0 break-words">{{ $item }}</span></li>@endforeach
        </ul>
    </section>
@endif
