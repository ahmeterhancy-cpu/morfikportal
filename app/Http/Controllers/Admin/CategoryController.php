<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.categories', ['categories' => Category::withCount('courses')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $this->adminOnly($request);
        $data = $this->data($request);
        $category = new Category($data + ['slug' => $this->slug($data['name'])]);
        if ($request->hasFile('image')) {
            $category->image_path = ImageUpload::store($request->file('image'), 'categories', 1000);
        }
        $category->save();

        return back()->with('status', __('Kategori eklendi.'));
    }

    public function update(Request $request, Category $category)
    {
        $this->adminOnly($request);
        $category->fill($this->data($request));
        if ($request->boolean('remove_image')) {
            ImageUpload::delete($category->image_path);
            $category->image_path = null;
        }
        if ($request->hasFile('image')) {
            ImageUpload::delete($category->image_path);
            $category->image_path = ImageUpload::store($request->file('image'), 'categories', 1000);
        }
        $category->save();

        return back()->with('status', __('Kaydedildi.'));
    }

    /** İçinde kurs olan kategori silinmez (kurslar kategorisiz kalırdı). */
    public function destroy(Request $request, Category $category)
    {
        $this->adminOnly($request);
        if ($category->courses()->exists()) {
            return back()->with('error', __('Bu kategoride kurs var; önce kursları başka kategoriye taşıyın.'));
        }
        ImageUpload::delete($category->image_path);
        $category->delete();

        return back()->with('status', __('Kategori silindi.'));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }

    private function data(Request $request): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'], 'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [], ['name' => 'kategori adı', 'image' => 'görsel']);

        return ['name' => $v['name'], 'description' => $v['description'] ?? null, 'sort_order' => (int) ($v['sort_order'] ?? 0)];
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name, '-', 'tr') ?: 'kategori';
        $slug = $base;
        for ($i = 2; Category::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
