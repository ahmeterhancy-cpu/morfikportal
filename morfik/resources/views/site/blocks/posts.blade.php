@if ($posts->isNotEmpty())
<section class="container-page pt-14">
    <x-site.section-title :title="$block->title ?: __('Blogdan')" link="/blog" />
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($posts as $post)@include('site.blog._card')@endforeach</div>
</section>
@endif
