<?php

namespace App\Http\Controllers\Site;

use App\Enums\CourseType;
use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Page;

class SeoController extends Controller
{
    public function robots()
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /panel', 'Disallow: /yonetim', 'Disallow: /sepet', 'Disallow: /odeme', 'Disallow: /_ops', '', 'Sitemap: '.url('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap()
    {
        $urls = [['/', null], ['/egitimler', null], ['/etkinlikler', null], ['/egitmenler', null], ['/hakkimizda', null], ['/iletisim', null], ['/sss', null]];
        if (feature('shop')) {
            $urls[] = ['/magaza', null];
            foreach (\App\Models\Product::published()->get(['slug', 'updated_at']) as $p) {
                $urls[] = ['/magaza/'.$p->slug, $p->updated_at];
            }
        } else {
            $urls[] = ['/kitaplar', null];
        }
        if (feature('appointments')) {
            $urls[] = ['/danismanlik', null];
            $urls[] = ['/sifa-ve-enerji', null];
        }
        if (feature('membership_page')) {
            $urls[] = ['/uyelik', null];
        }
        if (feature('certificates')) {
            $urls[] = ['/sertifika-dogrula', null];
        }

        foreach (Course::published()->get(['slug', 'type', 'updated_at']) as $course) {
            $prefix = $course->hasCurriculum() ? '/egitimler/' : '/etkinlikler/';
            $urls[] = [$prefix.$course->slug, $course->updated_at];
        }
        foreach (\App\Models\InstructorProfile::public()->get(['slug', 'updated_at']) as $p) {
            $urls[] = ['/egitmenler/'.$p->slug, $p->updated_at];
        }
        foreach (Page::where('kind', 'legal')->where('status', PageStatus::Published->value)->get(['slug', 'updated_at']) as $page) {
            $urls[] = ['/yasal/'.$page->slug, $page->updated_at];
        }
        // Yönetim › Sayfalar'dan eklenen serbest sayfalar
        foreach (Page::where('kind', 'page')->where('slug', '!=', 'hakkimizda')->where('status', PageStatus::Published->value)->get(['slug', 'updated_at']) as $page) {
            $urls[] = ['/sayfa/'.$page->slug, $page->updated_at];
        }
        if (feature('blog')) {
            $last = \App\Models\Post::published()->max('published_at');
            $urls[] = ['/blog', $last ? \Illuminate\Support\Carbon::parse($last) : null];
            foreach (\App\Models\PostCategory::whereHas('posts', fn ($q) => $q->published())->get(['slug', 'updated_at']) as $c) {
                $urls[] = ['/blog/kategori/'.$c->slug, null];
            }
            foreach (\App\Models\Post::published()->get(['slug', 'updated_at']) as $post) {
                $urls[] = ['/blog/'.$post->slug, $post->updated_at];
            }
        }

        return response()->view('site.sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
