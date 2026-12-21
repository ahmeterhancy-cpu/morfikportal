@if ($sessions->isNotEmpty())
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title" link="/etkinlikler" />
    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">@foreach ($sessions as $session)<x-site.session-card :session="$session" />@endforeach</div>
</section>
@endif
