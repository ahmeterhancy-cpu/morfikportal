@if (feature('membership_page') && $plans->isNotEmpty())
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title" link="/uyelik" />
    <div class="grid gap-5 md:grid-cols-2">
        @foreach ($plans as $plan)
            <x-ui.card :href="url('/uyelik')"><h3 class="text-xl">{{ $plan->name }}</h3><p class="mt-1 text-sm text-muted">{{ $plan->period->label() }}</p>
                @if ($plan->features)<ul class="mt-3 space-y-1.5 text-sm">@foreach ($plan->features as $f)<li class="flex gap-2"><span class="text-brand" aria-hidden="true">✓</span><span>{{ $f }}</span></li>@endforeach</ul>@endif
                <p class="mt-3 text-2xl font-semibold">{{ money($plan->price) }}</p></x-ui.card>
        @endforeach
    </div>
</section>
@endif
