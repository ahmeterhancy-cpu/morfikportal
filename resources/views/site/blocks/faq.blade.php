@if ($faqs->isNotEmpty())
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title" link="/sss" />
    <div class="max-w-3xl border-t border-line">@foreach ($faqs as $faq)<x-ui.accordion :title="$faq->question">{{ $faq->answer }}</x-ui.accordion>@endforeach</div>
</section>
@endif
