<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

/**
 * سوال متداول (صفحه‌ی عمومی /faq و «معرفی سوالات متداول» در مدیریت).
 * دسته‌بندی‌ها ثابت‌اند و از config('site.faq_categories') می‌آیند.
 */
#[Fillable(['category', 'question', 'answer'])]
class Faq extends Model
{
    /** دسته‌بندی‌های قابل انتخاب: کلید => عنوان (بدون «همه سوالات»). */
    public static function categories(): array
    {
        return Arr::except(config('site.faq_categories'), 'all');
    }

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
            'category' => $this->category,
            'question' => $this->question,
            'answer' => $this->answer,
            'files' => $this->files->map(fn (FaqFile $file) => [
                'title' => $file->title,
                'name' => $file->name,
                'size' => $file->size ?: '—',
                'url' => $file->download_url,
            ])->all(),
        ];
    }
}
