<?php

namespace App\Http\Controllers\Site;

use App\Actions\Enrollments\EnrollInFreeCourse;
use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use InvalidArgumentException;

class FreeEnrollmentController extends Controller
{
    public function store(Request $request, string $slug, EnrollInFreeCourse $enroll)
    {
        $course = Course::published()->where('slug', $slug)->firstOrFail();

        try {
            $enroll->handle($request->user(), $course);
        } catch (InvalidArgumentException $e) {
            return redirect($course->publicUrl())->with('cart_error', $e->getMessage());
        }

        return redirect('/panel/egitimlerim/'.$course->slug.'/izle')->with('status', __('Kaydınız tamamlandı, iyi çalışmalar.'));
    }
}
