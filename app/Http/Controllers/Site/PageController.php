<?php

namespace App\Http\Controllers\Site;

use App\Enums\CourseType;
use App\Enums\PageStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Faq;
use App\Models\HomeBlock;
use App\Models\Page;
use App\Models\Review;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home()
    {
        $blocks = HomeBlock::where('is_active', true)->orderBy('sort_order')->get();

        return view('site.home', ['blocks' => $blocks]);
    }

    public function about()
    {
        $page = Page::where('slug', 'hakkimizda')->firstOrFail();
        abort_unless($page->status === PageStatus::Published, 404);

        return view('site.page', ['page' => $page]);
    }

    /** Yönetim › Sayfalar'dan eklenen serbest sayfa (/sayfa/{slug}). Taslak 404. */
    public function show(string $slug)
    {
        if ($slug === 'hakkimizda') {
            return redirect('/hakkimizda', 301);
        }
        $page = Page::where('kind', 'page')->where('slug', $slug)->where('status', PageStatus::Published->value)->firstOrFail();

        return view('site.page', ['page' => $page]);
    }

    public function faq()
    {
        $faqs = Faq::where('is_published', true)->orderBy('sort_order')->get()->groupBy(fn ($f) => $f->category ?: __('Genel'));

        return view('site.faq', ['groups' => $faqs]);
    }

    /** Yasal metin: yayımlanmadıysa sayfa görünür ama uyarı verir (kayıt/ödeme kilidi docs/05). */
    public function legal(string $slug)
    {
        $page = Page::where('kind', 'legal')->where('slug', $slug)->firstOrFail();

        return view('site.legal', ['page' => $page]);
    }

    public function verifyCertificate(Request $request)
    {
        $code = strtoupper(trim((string) $request->query('kod', '')));
        $certificate = $code !== '' ? Certificate::with(['user', 'course'])->where('verification_code', $code)->first() : null;

        return view('site.certificate-verify', ['code' => $code, 'certificate' => $certificate]);
    }

    /** Ana sayfa blokları için veri (partial'lar bunu kullanır). */
    public static function blockData(HomeBlock $block): array
    {
        $limit = (int) ($block->settings['limit'] ?? 6);

        return match ($block->type) {
            'featured_courses' => ['courses' => Course::published()->with('category')->whereIn('type', \App\Enums\CourseType::curriculumValues())->orderByDesc('is_featured')->orderByDesc('published_at')->limit($limit)->get()],
            'upcoming_events' => ['sessions' => CourseSession::with('course')->whereHas('course', fn ($c) => $c->published())->where('status', 'scheduled')->where('starts_at', '>=', now())->orderBy('starts_at')->limit($limit)->get()],
            'plans' => ['plans' => \App\Models\SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get()],
            // Yalnız onaylı ve yöneticinin "Ana sayfada göster" işaretlediği yorumlar
            'reviews' => ['reviews' => Review::with(['user:id,name', 'course:id,title'])->where('status', ReviewStatus::Approved->value)->where('show_on_home', true)->whereHas('course')->latest()->limit($limit)->get()],
            'instructors' => ['profiles' => \App\Models\InstructorProfile::public()->with('user')->orderByDesc('is_featured')->orderBy('sort_order')->limit($limit)->get()],
            // Mağaza açıkken tüm yayındaki ürünler (kitap, dijital, kargolu); kapalıyken yalnız kitap vitrini
            'books' => ['books' => \App\Models\Product::published()->unless(feature('shop'), fn ($q) => $q->where('is_book', true))
                ->orderBy('sort_order')->orderByDesc('id')->limit((int) ($block->settings['limit'] ?? 8))->get()],
            'faq' => ['faqs' => Faq::where('is_published', true)->orderBy('sort_order')->limit($limit)->get()],
            'posts' => ['posts' => feature('blog') ? \App\Models\Post::published()->with('category')->orderByDesc('is_featured')->latest('published_at')->limit(min($limit, 6))->get() : collect()],
            // Satıştaki danışmanlık/şifa paketleri (yönetimdeki sıraya göre); modül kapalıysa boş
            'consulting' => ['packages' => feature('appointments') ? \App\Models\ConsultingPackage::where('is_active', true)->orderBy('sort_order')->orderBy('price')->limit((int) ($block->settings['limit'] ?? 3))->get() : collect()],
            default => [],
        };
    }
}
