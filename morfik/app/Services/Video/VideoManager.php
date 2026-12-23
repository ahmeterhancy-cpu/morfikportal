<?php

namespace App\Services\Video;

use App\Contracts\VideoProvider;
use App\Models\Lesson;

/** Dersin kendi sağlayıcısına, yoksa VIDEO_PROVIDER varsayılanına göre oynatıcı adresi üretir. */
class VideoManager
{
    public function provider(string $name): VideoProvider
    {
        return match ($name) {
            'bunny' => new BunnyStreamProvider,
            'vimeo' => new VimeoProvider,
            'youtube' => new YoutubeProvider,
            default => new class implements VideoProvider
            {
                public function embedUrl(Lesson $lesson): ?string
                {
                    return null; // fake: oynatıcı yerine yer tutucu gösterilir
                }
            },
        };
    }

    public function embedUrl(Lesson $lesson): ?string
    {
        return $this->provider($lesson->video_provider ?: (string) config('morfik.video.driver', 'fake'))->embedUrl($lesson);
    }
}
