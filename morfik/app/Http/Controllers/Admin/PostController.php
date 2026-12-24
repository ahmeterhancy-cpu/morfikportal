<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\PostRequest;
use App\Models\Post;
use App\Models\PostCategory;
use App\Services\Content\Slugger;
use App\Support\Html;
use App\Support\ImageUpload;
use Illuminate\Http\Request;

/** Blog yazıları: taslak/yayın, ileri tarihli yayın, kategori, kapak, SEO, öne çıkarma. */
class PostController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);
        $tab = (string) $request->query('durum', '');
        $q = trim((string) $request->query('q', ''));

        $base = Post::query()->when($q !== '', fn ($w) => $w->where('title', 'like', '%'.$q.'%'))
            ->when($request->filled('kategori'), fn ($w) => $w->where('post_category_id', (int) $request->query('kategori')));
        $counts = [
            '' => (clone $base)->count(),
            'published' => (clone $base)->published()->count(),
            'scheduled' => (clone $base)->where('status', 'published')->where('published_at', '>', now())->count(),
            'draft' => (clone $base)->where('status', 'draft')->count(),
        ];
        $posts = $base->with('category')
            ->when($tab === 'published', fn ($w) => $w->published())
            ->when($tab === 'scheduled', fn ($w) => $w->where('status', 'published')->where('published_at', '>', now()))
            ->when($tab === 'draft', fn ($w) => $w->where('status', 'draft'))
            ->orderByRaw('published_at is null desc')->latest('published_at')->latest('id')->paginate(25)->withQueryString();

        return view('admin.posts.index', ['posts' => $posts, 'counts' => $counts, 'tab' => $tab, 'q' => $q, 'categories' => PostCategory::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all()]);
    }

    public function create(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.posts.form', ['post' => new Post(['status' => PageStatus::Draft]), 'categories' => $this->categories()]);
    }

    public function store(PostRequest $request)
    {
        $post = new Post(['author_id' => $request->user()->id]);
        $this->fill($post, $request);

        return redirect()->route('admin.posts.edit', $post)->with('status', __('Yazı kaydedildi.'));
    }

    public function edit(Request $request, Post $post)
    {
        $this->adminOnly($request);

        return view('admin.posts.form', ['post' => $post, 'categories' => $this->categories()]);
    }

    public function update(PostRequest $request, Post $post)
    {
        $this->fill($post, $request);

        return back()->with('status', __('Yazı kaydedildi.'));
    }

    /** Planlı veya taslak yazıyı hemen yayına al (yayın tarihi = şimdi). */
    public function publishNow(Post $post)
    {
        $post->forceFill(['status' => PageStatus::Published->value, 'published_at' => now()])->save();

        return back()->with('status', __('Yazı yayına alındı.'));
    }

    public function destroy(Request $request, Post $post)
    {
        $this->adminOnly($request);
        ImageUpload::delete($post->cover_path);
        $post->delete();

        return redirect()->route('admin.posts.index')->with('status', __('Yazı silindi.'));
    }

    private function fill(Post $post, PostRequest $request): void
    {
        $v = $request->validated();
        $publish = $v['status'] === PageStatus::Published->value;

        $post->fill([
            'title' => $v['title'], 'post_category_id' => $v['post_category_id'] ?? null,
            'excerpt' => $v['excerpt'] ?? null, 'body' => Html::clean($v['body'] ?? null), 'cover_alt' => $v['cover_alt'] ?? null,
            'seo_title' => $v['seo_title'] ?? null, 'seo_description' => $v['seo_description'] ?? null,
            'status' => $v['status'], 'is_featured' => $request->boolean('is_featured'),
        ]);
        $post->slug = Slugger::unique(Post::class, ($v['slug'] ?? null) ?: ($post->slug ?: $v['title']), $post->id, 'yazi', ['rss-xml', 'kategori']);
        // Yayında: tarih girilmediyse şimdi (ileri tarih = planlı yayın)
        $post->published_at = $request->publishedAt() ?? ($publish ? ($post->published_at ?? now()) : null);

        if ($request->boolean('remove_cover') || $request->hasFile('cover')) {
            ImageUpload::delete($post->cover_path);
            $post->cover_path = $request->hasFile('cover') ? ImageUpload::store($request->file('cover'), 'posts', 1600) : null;
        }
        $post->save();
    }

    private function categories(): array
    {
        return PostCategory::orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all();
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
