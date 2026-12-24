<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\AnnouncementRequest;
use App\Models\Announcement;
use App\Support\ImageUpload;
use Illuminate\Http\Request;

/** Duyurular: üst şerit (tüm sayfalar) ve ana sayfa açılır penceresi; tarih aralığıyla zamanlanır. */
class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.announcements', ['announcements' => Announcement::orderByDesc('is_active')->orderBy('sort_order')->orderByDesc('id')->get()]);
    }

    public function store(AnnouncementRequest $request)
    {
        $a = new Announcement($request->payload());
        if ($request->hasFile('image')) {
            $a->image_path = ImageUpload::store($request->file('image'), 'announcements', 1200);
        }
        $a->save();

        return back()->with('status', __('Duyuru eklendi.'));
    }

    public function update(AnnouncementRequest $request, Announcement $announcement)
    {
        $announcement->fill($request->payload());
        if ($request->boolean('remove_image') || $request->hasFile('image')) {
            ImageUpload::delete($announcement->image_path);
            $announcement->image_path = $request->hasFile('image') ? ImageUpload::store($request->file('image'), 'announcements', 1200) : null;
        }
        $announcement->save();

        return back()->with('status', __('Duyuru kaydedildi.'));
    }

    public function destroy(Request $request, Announcement $announcement)
    {
        $this->adminOnly($request);
        ImageUpload::delete($announcement->image_path);
        $announcement->delete();

        return back()->with('status', __('Duyuru silindi.'));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}
