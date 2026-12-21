<?php

namespace App\Services\Video;

use App\Contracts\VideoProvider;
use App\Models\Lesson;

/** Çerezsiz (nocookie) gömme. Liste dışı videolar için kimlik yeterlidir. */
class YoutubeProvider implements VideoProvider
{
    public function embedUrl(Lesson $lesson): ?string
    {
        $id = (string) $lesson->video_ref;
        if (preg_match('~(?:v=|youtu\.be/|embed/)([A-Za-z0-9_-]{11})~', $id, $m)) {
            $id = $m[1];
        }

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? 'https://www.youtube-nocookie.com/embed/'.$id.'?rel=0' : null;
    }
}
