<?php

namespace App\Models;

use App\Models\Concerns\HasTags;
use App\Support\RichText;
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

    /** همان شکلی که صفحه‌ی عمومی faq.blade.php می‌خواند. */
    public function toPublicArray(): array
    {
        return [
            'id' => 'faq-'.$this->id,
            'category' => $this->tags->pluck('id')->implode(' '),  // مقدار data-filter-category (شناسه‌ی تگ‌ها)
            'tags' => $this->tags->pluck('name')->all(),
            'question' => $this->question,
            'answer' => RichText::sanitize($this->answer),   // HTML امن (پررنگ/رنگ/خط جدید) برای چاپ با {!! !!}
            'answer_text' => RichText::plain($this->answer), // متن ساده برای جستجو
            'files' => $this->files->map(fn (FaqFile $file) => [
                'title' => $file->title,
                'name' => $file->name,
                'size' => $file->size ?: '—',
                'url' => $file->download_url,
            ])->all(),
        ];
    }
}
