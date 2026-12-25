<x-layouts.site :title="$profile->name" :description="$profile->headline ?: __(':name eğitmen profili', ['name' => $profile->name])" :image="$profile->photo_url">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode(array_filter(['@'.'context' => 'https://schema.org', '@type' => 'Person', 'name' => $profile->name, 'jobTitle' => $profile->headline, 'image' => $profile->photo_url, 'url' => url('/egitmenler/'.$profile->slug), 'sameAs' => array_values($profile->links()) ?: null]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    </x-slot:head>
    <div class="container-page py-10">
        <x-ui.breadcrumb :items="[__('Eğitmenler') => url('/egitmenler'), $profile->name => null]" />
        <div class="mt-6 grid gap-10 lg:grid-cols-3">
            <aside class="lg:col-span-1">
                <x-site.avatar :profile="$profile" class="aspect-square w-full max-w-sm rounded-lg text-7xl" />
                <p class="mt-5 flex gap-6 text-sm text-muted">
                    <span><b class="block text-2xl text-ink">{{ $courses->count() + $live->count() + $events->count() }}</b>{{ __('eğitim') }}</span>
                    @if ($rating)<span><b class="block text-2xl text-ink">★ {{ number_format($rating, 1, ',', '') }}</b>{{ __('ortalama puan') }}</span>@endif
                </p>
                @if ($booking)<x-ui.button href="#randevu" variant="secondary" class="mt-5">{{ __('Randevu al') }}</x-ui.button>@endif
                @if ($profile->links())
                    <ul class="mt-5 flex flex-wrap gap-2">@foreach ($profile->links() as $label => $href)<li><a href="{{ $href }}" rel="noopener nofollow" target="_blank" class="inline-flex h-10 items-center rounded-md border border-line-strong px-3 text-sm hover:border-ink">{{ $label }}</a></li>@endforeach</ul>
                @endif
            </aside>
            <div class="lg:col-span-2">
                <h1 class="text-3xl md:text-4xl">{{ $profile->name }}</h1>
                @if ($profile->headline)<p class="mt-2 text-lg text-muted">{{ $profile->headline }}</p>@endif
                @if ($profile->specialtyList())<p class="mt-4 flex flex-wrap gap-2">@foreach ($profile->specialtyList() as $s)<span class="rounded-md bg-brand-50 px-2.5 py-1 text-sm text-brand">{{ $s }}</span>@endforeach</p>@endif
                @if ($profile->bio)
                    <h2 class="mt-10 text-2xl">{{ __('Biyografi') }}</h2>
                    <div class="mt-3 space-y-4 text-lg leading-relaxed [&_h3]:pt-4 [&_h3]:text-xl [&_h3]:font-semibold [&_h4]:pt-2 [&_h4]:text-lg [&_h4]:font-semibold [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-6 [&_li]:pl-1 [&_strong]:font-semibold [&_blockquote]:border-l-4 [&_blockquote]:border-brand [&_blockquote]:bg-brand-50 [&_blockquote]:px-5 [&_blockquote]:py-3 [&_blockquote]:text-xl [&_blockquote]:italic [&_a]:text-brand [&_a]:underline">{!! $profile->bioHtml() !!}</div>
                @endif

                @if ($booking)@include('site.instructors._booking')@endif

                @if ($courses->isNotEmpty())
                    <h2 class="mt-12 text-2xl">{{ __('Online eğitimleri') }}</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">@foreach ($courses as $course)<x-site.course-card :course="$course" />@endforeach</div>
                @endif
                @if ($live->isNotEmpty())
                    <h2 class="mt-12 text-2xl">{{ __('Canlı online eğitimleri') }}</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">@foreach ($live as $course)<x-site.course-card :course="$course" />@endforeach</div>
                @endif
                @if ($events->isNotEmpty())
                    <h2 class="mt-12 text-2xl">{{ __('Yüz yüze etkinlikleri') }}</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">@foreach ($events as $course)<x-site.course-card :course="$course" />@endforeach</div>
                @endif
                @if ($courses->isEmpty() && $live->isEmpty() && $events->isEmpty())<p class="mt-10 text-muted">{{ __('Yayında eğitim yok.') }}</p>@endif
            </div>
        </div>
    </div>
</x-layouts.site>
