<?php

namespace App\Support;

/** Kurs tanıtım videosu: YouTube / Vimeo / Bunny bağlantısını gizlilik dostu gömme adresine çevirir. */
class IntroVideo
{
    public static function embedUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtube-nocookie\.com/embed/|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1].'?rel=0';
        }

        if (preg_match('~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)(?:/([A-Za-z0-9]+))?~i', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1].(isset($m[2]) ? '?h='.$m[2].'&dnt=1' : '?dnt=1');
        }

        if (preg_match('~^https?://(?:iframe|player)\.mediadelivery\.net/(?:embed|play)/(\d+)/([A-Za-z0-9-]{36})~i', $url, $m)) {
            return 'https://iframe.mediadelivery.net/embed/'.$m[1].'/'.$m[2].'?autoplay=false';
        }

        return null;
    }
}
