<?php

namespace App\Models;

use App\Models\Concerns\StoresZipFile;
use App\Support\Fa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** فایل نصبی یک محصول به تفکیک نسخه و گروه کاربری (مدیریت ← انتشار نسخه‌ها). آپدیت‌ها: ReleaseUpdate. */
#[Fillable(['product_id', 'version', 'group_no', 'description', 'file_path', 'file_name', 'file_size'])]
class ReleaseFile extends Model
{
    use StoresZipFile;

    /** دیسک خصوصی (storage/app/private)؛ فایل‌ها آدرس عمومی ندارند */
    public const DISK = 'local';

    public const DIRECTORY = 'releases';

    /** شماره‌ی گروه ⇒ عنوان؛ فهرست مشترک کل پروژه (فایل‌های نصبی و محصولات کاربر): عمومی + گروه ۱ تا ۲۰ */
    public const GROUPS = [
        0 => 'عمومی', 1 => 'گروه ۱', 2 => 'گروه ۲', 3 => 'گروه ۳', 4 => 'گروه ۴', 5 => 'گروه ۵',
        6 => 'گروه ۶', 7 => 'گروه ۷', 8 => 'گروه ۸', 9 => 'گروه ۹', 10 => 'گروه ۱۰',
        11 => 'گروه ۱۱', 12 => 'گروه ۱۲', 13 => 'گروه ۱۳', 14 => 'گروه ۱۴', 15 => 'گروه ۱۵',
        16 => 'گروه ۱۶', 17 => 'گروه ۱۷', 18 => 'گروه ۱۸', 19 => 'گروه ۱۹', 20 => 'گروه ۲۰',
    ];

    protected static function booted(): void
    {
        // با حذف فایل نصبی، آپدیت‌هایش هم (همراه فایل‌هایشان) حذف می‌شوند
        static::deleting(fn (ReleaseFile $file) => $file->updates->each->delete());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ReleaseUpdate::class);
    }

    protected function groupLabel(): Attribute
    {
        return Attribute::get(fn () => self::GROUPS[$this->group_no] ?? self::GROUPS[0]);
    }

    /** نسخه‌ی واردشده (ارقام فارسی، ممیز یا اسلش) به شکل ذخیره‌سازی «major.minor» با ارقام لاتین. */
    public static function normalizeVersion(string $value): string
    {
        return trim((string) preg_replace('/[\/٫,]/u', '.', Fa::latin($value)));
    }

    /** ترتیب نزولی نسخه (جدیدترین اول). */
    public static function compareVersions(string $a, string $b): int
    {
        return version_compare($b, $a);
    }
}
