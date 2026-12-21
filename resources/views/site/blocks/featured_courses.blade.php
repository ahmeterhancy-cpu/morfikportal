@if ($courses->isNotEmpty())
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title" link="/egitimler" />
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($courses as $course)<x-site.course-card :course="$course" />@endforeach</div>
</section>
@endif
