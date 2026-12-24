<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Favorite;
use App\Services\Community\Favorites;
use Illuminate\Http\Request;

/** Favorilerim: eğitim ve etkinlik kartlarındaki kalp düğmesi. */
class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $favorites = Favorite::where('user_id', $request->user()->id)
            ->whereHas('course', fn ($c) => $c->published())
            ->with(['course' => fn ($c) => $c->with('category')])
            ->latest('id')->get();

        return view('panel.favorites', ['favorites' => $favorites]);
    }

    public function toggle(Request $request, Course $course, Favorites $favorites)
    {
        abort_unless($course->status->value === 'published', 404);
        $on = $favorites->toggle($request->user(), $course);

        if ($request->expectsJson()) {
            return response()->json(['favorited' => $on]);
        }

        return back()->with('status', $on ? __(':t favorilere eklendi.', ['t' => $course->title]) : __(':t favorilerden çıkarıldı.', ['t' => $course->title]));
    }
}
