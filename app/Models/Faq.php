<?php

namespace App\Models;

use App\Models\Concerns\HasTags;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * سوال متداول (صفحه‌ی عمومی /faq و «معرفی سوالات متداول» در مدیریت).
 * گروه‌بندی با تگ است (HasTags)؛ هر سوال می‌تواند چند تگ داشته باشد.
 */
#[Fillable(['question', 'answer'])]
class Faq extends Model
{
    use HasTags;

    protected static function booted(): void
    {
        // حذف تک‌تک تا فایل‌های بارگذاری‌شده هم از دیسک پاک شوند (cascade دیتابیس رویداد مدل را اجرا نمی‌کند)
        static::deleting(fn (Faq $faq) => $faq->files()->get()->each->delete());
    }

    public function files(): HasMany
    {
        return $this->hasMany(FaqFile::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * پاک‌سازی HTML پاسخ FAQ؛ فقط قالب‌بندی‌های متنی مجاز نگه داشته می‌شوند.
     * هر ویژگی، لینک، اسکریپت و عنصر اجرایی حذف می‌شود.
     */
    public static function sanitizeAnswer(string $html): string
    {
        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="faq-answer-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('faq-answer-root');
        if (! $root) {
            return e(strip_tags($html));
        }

        $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'span', 'font', 'div'];
        $clean = function (\DOMNode $node) use (&$clean, $allowed, $document): void {
            for ($child = $node->firstChild; $child;) {
                $next = $child->nextSibling;
                if ($child instanceof \DOMElement) {
                    $tag = strtolower($child->tagName);
                    if (! in_array($tag, $allowed, true)) {
                        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'svg', 'math'], true)) {
                            $node->removeChild($child);
                        } else {
                            $clean($child);
                            while ($child->firstChild) {
                                $node->insertBefore($child->firstChild, $child);
                            }
                            $node->removeChild($child);
                        }
                    } else {
                        $color = '';
                        $rawColor = $tag === 'font' ? $child->getAttribute('color') : '';
                        if ($tag === 'span' && preg_match('/(?:^|;)\s*color\s*:\s*(#[0-9a-f]{6}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))\s*(?:;|$)/i', $child->getAttribute('style'), $match)) {
                            $rawColor = $match[1];
                        }
                        if (preg_match('/^#[0-9a-f]{6}$/i', $rawColor)) {
                            $color = strtolower($rawColor);
                        } elseif (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/i', $rawColor, $rgb)) {
                            $color = sprintf('#%02x%02x%02x', min(255, (int) $rgb[1]), min(255, (int) $rgb[2]), min(255, (int) $rgb[3]));
                        }
                        while ($child->attributes->length) {
                            $child->removeAttributeNode($child->attributes->item(0));
                        }
                        if ($tag === 'font') {
                            $replacement = $document->createElement('span');
                            if ($color !== '') {
                                $replacement->setAttribute('style', 'color: '.$color);
                            }
                            while ($child->firstChild) {
                                $replacement->appendChild($child->firstChild);
                            }
                            $node->replaceChild($replacement, $child);
                            $clean($replacement);
                        } else {
                            if ($tag === 'span' && $color !== '') {
                                $child->setAttribute('style', 'color: '.$color);
                            }
                            $clean($child);
                        }
                    }
                } elseif (! ($child instanceof \DOMText)) {
                    $node->removeChild($child);
                }
                $child = $next;
            }
        };
        $clean($root);

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }
        return trim($result);
    }

    /** همان شکلی که صفحه‌ی عمومی faq.blade.php می‌خواند. */
    public function toPublicArray(): array
    {
        return [
            'id' => 'faq-'.$this->id,
            'category' => $this->tags->pluck('id')->implode(' '),  // مقدار data-filter-category (شناسه‌ی تگ‌ها)
            'tags' => $this->tags->pluck('name')->all(),
            'question' => $this->question,
            'answer' => self::sanitizeAnswer($this->answer),
            'files' => $this->files->map(fn (FaqFile $file) => [
                'title' => $file->title,
                'name' => $file->name,
                'size' => $file->size ?: '—',
                'url' => $file->download_url,
            ])->all(),
        ];
    }
}
