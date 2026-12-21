<?php

namespace App\Support;

/**
 * Shared rich HTML sanitizer for editor content: formatting, links, tables, local images and code.
 * Rebuilds tags and attributes from an explicit allowlist; safe to render with Blade {!! !!}.
 * Plain legacy answers keep their line breaks; code whitespace is preserved.
 */
class RichText
{
    private const TAG = '/(<\/?[a-zA-Z][^<>]*>)/u';

    /** Reconstruct a strict HTML allowlist; never render input attributes directly. */
    public static function sanitize(?string $html): string
    {
        $html = str_replace(["\r\n", "\r"], "\n", (string) $html);
        if (! preg_match(self::TAG, $html)) {
            $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return trim(str_replace("\n", '<br>', htmlspecialchars($text, ENT_QUOTES, 'UTF-8')));
        }
        $doc = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="rich-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $doc->getElementById('rich-root');
        if (! $root) return '';
        $out = self::children($root);
        $out = preg_replace('/^(?:\s|<br>)+|(?:\s|<br>)+$/u', '', $out) ?? '';
        return self::plain($out) !== '' || str_contains($out, '<img ') ? $out : '';
    }

    private static function children(\DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) $html .= self::node($child);
        return $html;
    }

    private static function node(\DOMNode $node): string
    {
        if ($node instanceof \DOMText) return htmlspecialchars(str_replace("\u{00A0}", ' ', $node->textContent), ENT_QUOTES, 'UTF-8');
        if (! $node instanceof \DOMElement) return '';
        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'])) return '';
        if ($tag === 'br') return '<br>';
        if ($tag === 'img') {
            $src = $node->getAttribute('src');
            // Only images uploaded by our authenticated admin endpoint; no remote tracking or data URLs.
            if (! preg_match('#^/uploads/rich-editor/[a-f0-9-]{36}\.(png|jpg|webp)$#D', $src)) return '';
            return '<img src="'.htmlspecialchars($src, ENT_QUOTES, 'UTF-8').'" alt="'.htmlspecialchars(mb_substr($node->getAttribute('alt'), 0, 200), ENT_QUOTES, 'UTF-8').'">';
        }
        if ($tag === 'pre') {
            $code = $node->getElementsByTagName('code')->item(0);
            $class = $code?->getAttribute('class') ?? '';
            $language = preg_match('/(?:^|\s)language-(plaintext|javascript|typescript|php|python|sql|bash|json|xml|css|delphi)(?:\s|$)/', $class, $m) ? $m[1] : 'plaintext';
            return '<pre data-language="'.$language.'"><code class="language-'.$language.'">'.htmlspecialchars($node->textContent, ENT_QUOTES, 'UTF-8').'</code></pre>';
        }
        $inner = self::children($node);
        if ($tag === 'a') {
            $href = trim($node->getAttribute('href'));
            if (! self::safeLink($href)) return $inner;
            $sameTab = strtolower(trim($node->getAttribute('target'))) === '_self' || str_starts_with($href, '#');
            $attrs = $sameTab ? '' : ' target="_blank" rel="noopener noreferrer"';
            return '<a href="'.htmlspecialchars($href, ENT_QUOTES, 'UTF-8').'"'.$attrs.'>'.$inner.'</a>';
        }
        if ($tag === 'span' || $tag === 'font' || $tag === 'mark') {
            $color = self::color($tag, $node->ownerDocument->saveHTML($node));
            $background = self::background($node);
            $style = ($color ? 'color:'.$color.';' : '').($background ? 'background-color:'.$background.';' : '');
            return $style ? '<'.($tag === 'mark' ? 'mark' : 'span').' style="'.rtrim($style, ';').'">'.$inner.'</'.($tag === 'mark' ? 'mark' : 'span').'>' : $inner;
        }
        $tag = match ($tag) { 'b' => 'strong', 'i' => 'em', 'strike' => 's', 'div' => 'p', default => $tag };
        if (! in_array($tag, ['p', 'strong', 'em', 'u', 's', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'code', 'table', 'thead', 'tbody', 'tr', 'th', 'td'])) return $inner;
        $attrs = '';
        if (in_array($tag, ['p', 'h2', 'h3']) && preg_match('/(?:^|;)\s*text-align\s*:\s*(left|right|center|justify)\s*(?:;|$)/i', $node->getAttribute('style'), $alignment)) $attrs .= ' style="text-align:'.strtolower($alignment[1]).'"';
        if (in_array($tag, ['td', 'th']) && ($background = self::background($node))) $attrs .= ' style="background-color:'.$background.'"';
        if (in_array($tag, ['td', 'th'])) {
            foreach (['colspan', 'rowspan'] as $name) {
                $value = (int) $node->getAttribute($name);
                if ($value > 1 && $value <= 20) $attrs .= ' '.$name.'="'.$value.'"';
            }
        }
        return '<'.$tag.$attrs.'>'.$inner.'</'.$tag.'>';
    }

    private static function background(\DOMElement $node): ?string
    {
        if (! preg_match('/(?:^|;)\s*background-color\s*:\s*([^;]+)/i', $node->getAttribute('style'), $m)) return null;
        $value = trim($m[1]);
        return self::color('span', '<span style="color:'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'">');
    }

    public static function safeLink(string $url): bool
    {
        if (preg_match('/[\x00-\x20\\\\]/', $url)) return false;
        return preg_match('#^https?://[^/]+#i', $url) === 1
            || preg_match('/^mailto:[^@]+@[^@]+$/i', $url) === 1
            || preg_match('#^/(?!/)#', $url) === 1
            || preg_match('/^#[a-zA-Z0-9_\-\x{0600}-\x{06FF}]+$/u', $url) === 1;
    }

    /** متن بدون قالب (برای جستجو، شمارش طول و …). */
    public static function plain(?string $html): string
    {
        $text = strip_tags(str_ireplace(['<br>', '<br/>', '<br />', '</p>', '</li>', '</h2>', '</h3>', '</td>', '</th>', '</pre>'], ' ', (string) $html));
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? '');
    }

    /** رنگ متن از style="color: …" (span) یا color="…" (font)، به شکل #rrggbb؛ مقدار نامعتبر → null. */
    private static function color(string $name, string $tag): ?string
    {
        $value = null;
        if ($name === 'font') {
            if (preg_match('/\scolor\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/i', $tag, $m)) {
                $value = end($m);
            }
        } elseif (preg_match('/\sstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag, $m)) {
            $style = html_entity_decode(end($m), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (preg_match('/(?:^|;)\s*color\s*:\s*([^;]+)/i', $style, $c)) {
                $value = $c[1];
            }
        }
        if ($value === null) {
            return null;
        }

        $value = strtolower(trim($value));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $h)) {
            return '#'.$h[1].$h[1].$h[2].$h[2].$h[3].$h[3];
        }
        if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
            return $value;
        }
        if (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/', $value, $rgb) && max($rgb[1], $rgb[2], $rgb[3]) <= 255) {
            return sprintf('#%02x%02x%02x', $rgb[1], $rgb[2], $rgb[3]);
        }

        return null;
    }
}
