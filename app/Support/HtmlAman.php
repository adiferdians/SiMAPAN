<?php

namespace App\Support;

/**
 * Membersihkan HTML dari editor Quill (mis. agenda risalah) sebelum disimpan atau ditampilkan.
 * Hanya tag format teks yang diizinkan; semua atribut dibuang kecuali class "ql-*"
 * dan href http/https/mailto pada <a>. Script, iframe, style, dan event handler (onerror, dll) hilang.
 */
class HtmlAman
{
    /** Tag yang boleh tetap ada */
    private const TAG_BOLEH = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup',
        'ol', 'ul', 'li', 'a', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'pre', 'code', 'span',
    ];

    /** Tag yang dibuang beserta seluruh isinya */
    private const TAG_BUANG_ISI = [
        'script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template',
        'svg', 'math', 'textarea', 'select', 'button', 'form', 'head', 'title', 'meta', 'link',
    ];

    public static function bersihkan(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }
        // Tanpa tag sama sekali: cukup di-escape
        if (! str_contains($html, '<') && ! str_contains($html, '&')) {
            return e($html);
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="__akar">' . $html . '</div>',
            LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        $akar = null;
        foreach ($dom->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === '__akar') {
                $akar = $div;
                break;
            }
        }
        if (! $akar) {
            return e(strip_tags($html));
        }

        self::bersihkanAnak($akar);

        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            $hasil .= $dom->saveHTML($anak);
        }

        return $hasil;
    }

    private static function bersihkanAnak(\DOMNode $induk): void
    {
        // Salin dulu karena daftar anak berubah saat node dipindah/dihapus
        foreach (iterator_to_array($induk->childNodes) as $node) {
            if ($node instanceof \DOMText) {
                continue;
            }
            if (! $node instanceof \DOMElement) {
                // komentar, CDATA, processing instruction
                $induk->removeChild($node);
                continue;
            }

            $tag = strtolower($node->nodeName);

            if (in_array($tag, self::TAG_BUANG_ISI, true)) {
                $induk->removeChild($node);
                continue;
            }

            self::bersihkanAnak($node);

            if (! in_array($tag, self::TAG_BOLEH, true)) {
                // Tag tak dikenal (img, div, dll): buang tagnya, pertahankan isinya
                while ($node->firstChild) {
                    $induk->insertBefore($node->firstChild, $node);
                }
                $induk->removeChild($node);
                continue;
            }

            self::bersihkanAtribut($node, $tag);
        }
    }

    private static function bersihkanAtribut(\DOMElement $el, string $tag): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $nama = strtolower($attr->nodeName);
            $nilai = trim($attr->nodeValue);

            $boleh = match (true) {
                $nama === 'class' => (bool) preg_match('/^(ql-[a-z0-9-]+)(\s+ql-[a-z0-9-]+)*$/', $nilai),
                $tag === 'a' && $nama === 'href' => (bool) preg_match('~^(https?://|mailto:)~i', $nilai),
                default => false,
            };

            if (! $boleh) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        if ($tag === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('target', '_blank');
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }
}
