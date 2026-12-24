<?php

namespace App\Services\Courses;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Kurs açıklaması için izin listeli HTML temizleyici (saf PHP, DOMDocument).
 * İzinli: p, br, strong, em, u, h2–h4, ul/ol/li, blockquote, a[href] (http, https, mailto, tel, göreli).
 * b → strong, i → em. Tanınmayan etiketler açılır (metni kalır); script/style/iframe vb. içeriğiyle silinir.
 * Tüm öznitelikler atılır; yalnız güvenli bağlantının href'i kalır ve rel="noopener nofollow" eklenir.
 */
final class HtmlSanitizer
{
    private const ALLOWED = ['p', 'br', 'strong', 'em', 'u', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'a'];

    private const RENAME = ['b' => 'strong', 'i' => 'em', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4'];

    /** İçeriğiyle birlikte silinenler. */
    private const DROP = ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'option', 'noscript', 'template', 'svg', 'math', 'head', 'title', 'meta', 'link', 'base', 'video', 'audio', 'source', 'track', 'canvas', 'img', 'picture'];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = null;
        foreach ($doc->childNodes as $node) {
            if ($node instanceof DOMElement) {
                $root = $node;
                break;
            }
        }
        if (! $root) {
            return null;
        }

        self::walk($root, $doc);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        $out = trim($out);

        return trim(strip_tags($out)) === '' ? null : $out;
    }

    private static function walk(DOMNode $parent, DOMDocument $doc): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_TEXT_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
                if ($node->nodeType === XML_CDATA_SECTION_NODE) {
                    $parent->replaceChild($doc->createTextNode($node->textContent), $node);
                }

                continue;
            }
            if (! $node instanceof DOMElement) {
                $parent->removeChild($node); // yorum, işleme talimatı vb.

                continue;
            }

            $tag = strtolower($node->tagName);
            if (in_array($tag, self::DROP, true)) {
                $parent->removeChild($node);

                continue;
            }

            if (isset(self::RENAME[$tag])) {
                $node = self::rename($node, self::RENAME[$tag], $doc);
                $tag = self::RENAME[$tag];
            }

            if (! in_array($tag, self::ALLOWED, true)) {
                // Etiketi aç: önce içini temizle, sonra çocukları yerine taşı
                self::walk($node, $doc);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            $href = $tag === 'a' ? self::safeHref($node->getAttribute('href')) : null;
            foreach (iterator_to_array($node->attributes) as $attr) {
                $node->removeAttribute($attr->nodeName);
            }
            if ($tag === 'a') {
                if ($href === null) {
                    // güvensiz/boş bağlantı: metin kalır, bağlantı gider
                    self::walk($node, $doc);
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);

                    continue;
                }
                $node->setAttribute('href', $href);
                $node->setAttribute('rel', 'noopener nofollow');
            }

            self::walk($node, $doc);
        }
    }

    private static function rename(DOMElement $node, string $tag, DOMDocument $doc): DOMElement
    {
        $new = $doc->createElement($tag);
        while ($node->firstChild) {
            $new->appendChild($node->firstChild);
        }
        $node->parentNode->replaceChild($new, $node);

        return $new;
    }

    /** http(s), mailto, tel veya şemasız (göreli, #çapa) bağlantı; diğer her şema (javascript:, data:, vbscript:) reddedilir. */
    public static function safeHref(?string $href): ?string
    {
        $href = trim((string) $href);
        if ($href === '' || mb_strlen($href) > 2000) {
            return null;
        }
        // Tarayıcıların yok saydığı kontrol/boşluk karakterleri şemayı gizleyemesin
        $probe = strtolower(preg_replace('/[\x00-\x20\x7F]+/u', '', $href) ?? '');
        if (preg_match('/^([a-z][a-z0-9+.\-]*):/', $probe, $m)) {
            return in_array($m[1], ['http', 'https', 'mailto', 'tel'], true) ? $href : null;
        }
        if (str_starts_with($probe, '//')) {
            return 'https:'.$href; // şemasız harici adres
        }

        return $href; // /yol, #capa, sayfa?x=1
    }
}
