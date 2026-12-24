<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\PostCategoryRequest;
use App\Models\PostCategory;
use App\Services\Content\Slugger;
use Illuminate\Http\Request;

class PostCategoryController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);

        return view('admin.posts.categories', ['categories' => PostCategory::withCount('posts')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(PostCategoryRequest $request)
    {
        $v = $request->validated();
        PostCategory::create(['name' => $v['name'], 'description' => $v['description'] ?? null, 'sort_order' => (int) ($v['sort_order'] ?? 0), 'slug' => Slugger::unique(PostCategory::class, $v['name'], null, 'kategori')]);

        return back()->with('status', __('Kategori eklendi.'));
    }

    public function update(PostCategoryRequest $request, PostCategory $category)
    {
        $v = $request->validated();
        $category->update(['name' => $v['name'], 'description' => $v['description'] ?? null, 'sort_order' => (int) ($v['sort_order'] ?? 0)]);

        return back()->with('status', __('Kaydedildi.'));
    }

    /** Kategori silinince yazılar kategorisiz kalır (silinmez). */
    public function destroy(Request $request, PostCategory $category)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $category->delete();

        return back()->with('status', __('Kategori silindi; yazıları kategorisiz kaldı.'));
    }
}
