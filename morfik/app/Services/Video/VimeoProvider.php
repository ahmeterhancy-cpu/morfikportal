<?php

namespace App\Services\Video;

use App\Contracts\VideoProvider;
use App\Models\Lesson;

class VimeoProvider implements VideoProvider
{
    public function embedUrl(Lesson $lesson): ?string
    {
        // "123456789" veya "123456789/abcdef" (gizli bağlantı hash'i)
        if (! preg_match('~^(\d+)(?:/([A-Za-z0-9]+))?$~', (string) $lesson->video_ref, $m)) {
            return null;
        }

        return 'https://player.vimeo.com/video/'.$m[1].(isset($m[2]) ? '?h='.$m[2].'&dnt=1' : '?dnt=1');
    }
}
