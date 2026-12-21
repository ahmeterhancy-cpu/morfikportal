<?php

namespace App\Services\Events;

use App\Models\Ticket;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** Bilet QR'ı (SVG, Imagick gerekmez). İçerik: görevlinin okutunca açacağı yoklama adresi. */
class TicketQr
{
    public static function url(Ticket $ticket): string
    {
        return url('/yonetim/bilet/'.$ticket->code);
    }

    public static function svg(Ticket $ticket, int $size = 220): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));

        return $writer->writeString(self::url($ticket));
    }
}
