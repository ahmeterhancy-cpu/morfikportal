<?php

namespace App\Services\Video;

use App\Contracts\VideoProvider;
use App\Enums\VideoProviderType;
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

    public function providerName(Lesson $lesson): string
    {
        $p = $lesson->video_provider;

        return $p instanceof VideoProviderType ? $p->value : ($p ?: (string) config('morfik.video.driver', 'fake'));
    }

    /**
     * Gömme adresi. $start > 0 ise oynatıcı o saniyeden başlar (kaldığın yerden devam).
     * YouTube'da JS API açılır (konum bildirimi için postMessage).
     */
    public function embedUrl(Lesson $lesson, int $start = 0): ?string
    {
        $name = $this->providerName($lesson);
        $url = $this->provider($name)->embedUrl($lesson);
        if (! $url) {
            return null;
        }

        $start = max(0, $start);
        $sep = str_contains($url, '?') ? '&' : '?';

        return match ($name) {
            'youtube' => $url.$sep.'enablejsapi=1'.($start ? '&start='.$start : ''),
            'vimeo' => $url.($start ? '#t='.$start.'s' : ''),
            'bunny' => $url.($start ? $sep.'t='.$start : ''),
            default => $url,
        };
    }
}
