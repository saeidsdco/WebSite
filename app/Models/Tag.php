<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * تگ (گروه) قابل‌تعریف توسط مدیر. هر تگ مال یک بخش است (scope: faq و بعداً ابزار، آموزش و …)
 * و با جدول taggables به هر تعداد آیتم وصل می‌شود. مدل‌ها با trait `HasTags` تگ می‌گیرند.
 */
#[Fillable(['scope', 'name'])]
class Tag extends Model
{
    /** حداکثر تعداد تگ برای هر آیتم و حداکثر طول نام تگ */
    public const MAX_PER_ITEM = 10;

    public const MAX_LENGTH = 50;

    /** نام یک‌دست: ي/ك عربی → فارسی، فاصله‌های اضافه حذف. */
    public static function clean(?string $name): string
    {
        $name = str_replace(['ي', 'ك'], ['ی', 'ک'], (string) $name);

        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    /** کلید مقایسه‌ی دو نام (بدون حساسیت به بزرگی/کوچکی حروف و نیم‌فاصله). */
    public static function key(?string $name): string
    {
        return mb_strtolower(str_replace("\u{200C}", '', self::clean($name)));
    }
}
