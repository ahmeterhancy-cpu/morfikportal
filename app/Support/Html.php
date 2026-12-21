<?php

namespace App\Support;

/** Yönetimden girilen HTML'i güvenli etiketlere indirger (XSS koruması). */
final class Html
{
    private const ALLOWED = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><a><blockquote><img><hr>';

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $html = strip_tags($html, self::ALLOWED);
        // olay özniteliklerini (onclick vb.) ve tehlikeli şemaları kaldır
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
        $html = preg_replace('/\s(href|src)\s*=\s*(["\'])\s*(javascript|data|vbscript):[^"\']*\2/i', '', $html) ?? $html;
        $html = preg_replace('/\s(style)\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html) ?? $html;

        return $html;
    }
}
