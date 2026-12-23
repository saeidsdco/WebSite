<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * تنظیمات نوار تبلیغات و تخفیفات بالای منوی اصلی (مدیریت ← تبلیغات و تخفیفات).
 * جدول فقط یک ردیف دارد؛ تا وقتی مدیر چیزی ذخیره نکرده، پیش‌فرض config/site.php → promo نمایش داده می‌شود.
 */
#[Fillable(['enabled', 'before_text', 'badge_text', 'after_text', 'ribbon_color', 'phones_text'])]
class PromoSetting extends Model
{
    /** رنگ روبان ⇒ عنوان */
    public const COLORS = ['red' => 'قرمز کلاسیک', 'orange' => 'نارنجی سیگما پلاس', 'emerald' => 'سبز تخفیف ویژه'];

    /** رنگ روبان ⇒ [بالا، پایین] گرادیان */
    public const RIBBONS = ['red' => ['#DC2626', '#B91C1C'], 'orange' => ['#EA580C', '#B83E00'], 'emerald' => ['#059669', '#047857']];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        $promo = (array) config('site.promo', []);

        return [
            'enabled' => (bool) ($promo['enabled'] ?? false),
            'before_text' => $promo['before_text'] ?? null,
            'badge_text' => $promo['badge_text'] ?? null,
            'after_text' => $promo['after_text'] ?? null,
            'ribbon_color' => $promo['ribbon_color'] ?? 'red',
            'phones_text' => ($promo['show_phones'] ?? true) ? config('site.contact.phones_text') : null,
        ];
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self(self::defaults());
    }
}
