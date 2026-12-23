<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CourseSession;
use App\Services\Events\WaitlistService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class WaitlistController extends Controller
{
    public function join(Request $request, CourseSession $session, WaitlistService $waitlist)
    {
        try {
            $waitlist->join($request->user(), $session);
        } catch (InvalidArgumentException $e) {
            return back()->with('cart_error', $e->getMessage());
        }

        return back()->with('status', __('Bekleme listesine eklendiniz. Yer açılırsa e-postayla haber vereceğiz.'));
    }

    public function leave(Request $request, CourseSession $session, WaitlistService $waitlist)
    {
        $waitlist->leave($request->user(), $session);

        return back()->with('status', __('Bekleme listesinden çıktınız.'));
    }
}
