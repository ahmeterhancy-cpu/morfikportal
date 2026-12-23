<?php

namespace App\Actions\Courses;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Support\ImageUpload;

/** Çöpteki kursu kalıcı siler; sipariş, erişim veya bilet kaydı varsa reddeder (muhasebe ve erişim geçmişi korunur). */
class ForceDeleteCourse
{
    public function blocked(Course $course): bool
    {
        $sessionIds = $course->sessions()->pluck('id');

        return Enrollment::where('course_id', $course->id)->exists()
            || OrderItem::where('purchasable_type', 'course')->where('purchasable_id', $course->id)->exists()
            || ($sessionIds->isNotEmpty() && (
                Ticket::whereIn('course_session_id', $sessionIds)->exists()
                || OrderItem::where('purchasable_type', 'course_session')->whereIn('purchasable_id', $sessionIds)->exists()
            ));
    }

    public function handle(Course $course): bool
    {
        if (! $course->trashed() || $this->blocked($course)) {
            return false;
        }

        $cover = $course->cover_path;
        $course->forceDelete();
        ImageUpload::delete($cover);

        return true;
    }
}
