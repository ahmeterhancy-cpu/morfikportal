<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\Request;

/** Herkese açık blog: liste (arama, kategori), yazı, RSS. Modül anahtarı `blog`. */
class BlogController extends Controller
{
    public function index(Request $request)
    {
        return $this->listing($request, null);
    }

    public function category(Request $request, string $slug)
    {
        return $this->listing($request, PostCategory::where('slug', $slug)->firstOrFail());
    }

    public function show(Request $request, string $slug)
    {
        $post = Post::with(['category', 'author'])->where('slug', $slug)->firstOrFail();
        // Yayında olmayan (taslak/planlı) yazı yalnız yöneticiye önizleme olarak açılır
        $preview = ! $post->isLive();
        abort_if($preview && ! $request->user()?->hasRole('yonetici'), 404);

        $related = Post::published()->whereKeyNot($post->id)
            ->when($post->post_category_id, fn ($q) => $q->orderByRaw('post_category_id = ? desc', [$post->post_category_id]))
            ->latest('published_at')->limit(3)->get();

        return view('site.blog.show', ['post' => $post, 'related' => $related, 'preview' => $preview]);
    }

    public function rss()
    {
        $posts = Post::published()->with('category')->latest('published_at')->limit(20)->get();

        return response()->view('site.blog.rss', ['posts' => $posts], 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    private function listing(Request $request, ?PostCategory $category)
    {
        $q = trim((string) $request->query('q', ''));
        $posts = Post::published()->with('category')
            ->when($category, fn ($w) => $w->where('post_category_id', $category->id))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', '%'.$q.'%')->orWhere('excerpt', 'like', '%'.$q.'%')))
            ->orderByDesc('is_featured')->latest('published_at')->paginate(9)->withQueryString();

        return view('site.blog.index', [
            'posts' => $posts, 'category' => $category, 'q' => $q,
            'categories' => PostCategory::whereHas('posts', fn ($p) => $p->published())->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
