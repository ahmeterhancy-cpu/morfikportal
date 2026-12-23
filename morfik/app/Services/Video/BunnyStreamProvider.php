<?php

namespace App\Services\Video;

use App\Contracts\VideoProvider;
use App\Models\Lesson;

/** Bunny Stream imzalı gömme: token = sha256(anahtar + video_id + son_kullanma). */
class BunnyStreamProvider implements VideoProvider
{
    public function embedUrl(Lesson $lesson): ?string
    {
        $library = config('morfik.video.bunny.library_id');
        $key = config('morfik.video.bunny.token_key');
        if (! $lesson->video_ref || ! $library) {
            return null;
        }

        $url = "https://iframe.mediadelivery.net/embed/{$library}/{$lesson->video_ref}?autoplay=false&preload=true";
        if ($key) {
            $expires = time() + (int) config('morfik.video.bunny.ttl', 3600);
            $url .= '&token='.hash('sha256', $key.$lesson->video_ref.$expires).'&expires='.$expires;
        }

        return $url;
    }
}
