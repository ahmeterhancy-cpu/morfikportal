<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;

/** Yorumlar ekranı: onaylı yorumu ana sayfa yorum bloğunda göster / kaldır (yalnız yönetici). */
class HomeReviewController extends Controller
{
    public function __invoke(Request $request, Review $review)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $on = (bool) $request->validate(['show_on_home' => ['required', 'boolean']])['show_on_home'];
        if ($on && $review->status !== ReviewStatus::Approved) {
            return back()->withErrors(['show_on_home' => __('Yalnız onaylı yorum ana sayfada gösterilebilir.')]);
        }
        $review->update(['show_on_home' => $on]);

        return back()->with('status', $on ? __('Yorum ana sayfada gösterilecek.') : __('Yorum ana sayfadan kaldırıldı.'));
    }
}
