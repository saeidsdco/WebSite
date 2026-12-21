<?php

namespace App\Support;

/**
 * متن قالب‌دار ساده (ویرایشگر متن پاسخ سوالات متداول): فقط پررنگ، رنگ متن و خط جدید.
 * خروجی همیشه فقط از <strong>، <span style="color:#rrggbb"> و <br> ساخته می‌شود؛ هر تگ/ویژگی دیگری حذف
 * و متن escape می‌شود، پس نتیجه برای چاپ با {!! !!} امن است. متن ساده‌ی قدیمی (بدون تگ) هم پشتیبانی می‌شود.
 */
class RichText
{
    private const BLOCKS = ['p', 'div', 'li', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'tr', 'table'];

    private const TAG = '/(<\/?[a-zA-Z][^<>]*>)/u';

    /** HTML ورودی (ویرایشگر یا دیتابیس) → HTML امن و یکدست. متن خالی → رشته‌ی خالی. */
    public static function sanitize(?string $html): string
    {
        $html = str_replace(["\r\n", "\r"], "\n", (string) $html);
        $html = preg_replace('/<!--.*?-->/s', '', $html) ?? '';
        $html = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1\s*>/is', '', $html) ?? '';

        // متن ساده‌ی قدیمی (بدون هیچ تگی): خط‌های جدید حفظ می‌شوند
        $plainInput = ! preg_match(self::TAG, $html);

        $out = '';
        $stack = [];           // تگ‌های باز: [نوع, تگ بستن]؛ تگ بستنِ خالی یعنی تگ مجازِ بی‌اثر (مثل span بدون رنگ)
        $breakPending = false; // بعد از بسته‌شدن یک بلوک، متن بعدی در خط جدید می‌آید

        $lineBreak = function () use (&$out, &$breakPending) {
            if ($out !== '' && ! str_ends_with($out, '<br>')) {
                $out .= '<br>';
            }
            $breakPending = false;
        };

        foreach (preg_split(self::TAG, $html, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $part) {
            if ($i % 2 === 0) {
                // متن
                $text = html_entity_decode($part, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = str_replace("\u{00A0}", ' ', $text);
                if (! $plainInput) {
                    $text = str_replace("\n", ' ', $text);
                }
                if (trim($text) === '') {
                    $out .= ($out !== '' && $text !== '' && ! str_ends_with($out, '<br>') && ! str_ends_with($out, ' ')) ? ' ' : '';

                    continue;
                }
                if ($breakPending) {
                    $lineBreak();
                }
                $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
                $out .= $plainInput ? str_replace("\n", '<br>', $text) : $text;

                continue;
            }

            // تگ
            preg_match('/^<(\/?)([a-zA-Z][a-zA-Z0-9]*)/', $part, $m);
            $closing = $m[1] === '/';
            $name = strtolower($m[2]);

            if ($name === 'br') {
                $out .= '<br>';
                $breakPending = false;

                continue;
            }

            if (in_array($name, self::BLOCKS, true)) {
                if ($closing) {
                    $breakPending = true;
                } else {
                    $lineBreak();
                }

                continue;
            }

            $kind = match ($name) {
                'b', 'strong' => 'strong',
                'span', 'font' => 'span',
                default => null,
            };
            if ($kind === null) {
                continue; // تگ غیرمجاز: فقط متن داخلش می‌ماند
            }

            if ($closing) {
                // بستن نزدیک‌ترین تگ هم‌نوع (و هر چه بعد از آن باز مانده)
                for ($k = count($stack) - 1; $k >= 0; $k--) {
                    if ($stack[$k][0] === $kind) {
                        while (count($stack) > $k) {
                            $out .= array_pop($stack)[1];
                        }
                        break;
                    }
                }

                continue;
            }

            if ($breakPending) {
                $lineBreak();
            }

            if ($kind === 'strong') {
                $out .= '<strong>';
                $stack[] = ['strong', '</strong>'];
            } elseif ($color = self::color($name, $part)) {
                $out .= '<span style="color:'.$color.'">';
                $stack[] = ['span', '</span>'];
            } else {
                $stack[] = ['span', ''];
            }
        }

        while ($stack) {
            $out .= array_pop($stack)[1];
        }

        // خط‌های خالی ابتدا و انتها حذف می‌شوند
        $out = preg_replace('/^(?:\s|<br>)+|(?:\s|<br>)+$/u', '', $out) ?? '';

        return self::plain($out) === '' ? '' : $out;
    }

    /** متن بدون قالب (برای جستجو، شمارش طول و …). */
    public static function plain(?string $html): string
    {
        $text = strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], ' ', (string) $html));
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
