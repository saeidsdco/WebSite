<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * فایل پیوست یک سوال متداول: فایل بارگذاری‌شده (path) یا لینک مستقیم (url).
 */
#[Fillable(['faq_id', 'title', 'name', 'size', 'path', 'url', 'sort_order'])]
class FaqFile extends Model
{
    public const DISK = 'uploads';

    public const DIRECTORY = 'faq';

    public const MAX_PER_FAQ = 10;

    public const MAX_KB = 20480; // ۲۰ مگابایت برای هر فایل

    /**
     * فقط این پسوندها بارگذاری می‌شوند. فایل با همین پسوند داخل public/uploads می‌نشیند،
     * پس هرگز پسوند اجرایی سرور (php, phtml, phar, htaccess, …) به این فهرست اضافه نشود.
     */
    public const EXTENSIONS = ['exe', 'msi', 'bat', 'reg', 'pdf', 'zip', 'rar', '7z', 'txt', 'png', 'jpg', 'jpeg', 'docx', 'xlsx'];

    protected static function booted(): void
    {
        static::deleting(function (FaqFile $file) {
            if ($file->path) {
                Storage::disk(self::DISK)->delete($file->path);
            }
        });
    }

    public function faq(): BelongsTo
    {
        return $this->belongsTo(Faq::class);
    }

    /** آدرس دانلود: فایل بارگذاری‌شده یا لینک مستقیم (null اگر هیچ‌کدام نیست). */
    protected function downloadUrl(): Attribute
    {
        return Attribute::get(fn () => $this->path ? asset('uploads/'.$this->path) : ($this->url ?: null));
    }

    /** نام فایل از روی لینک (آخرین بخش مسیر). */
    public static function nameFromUrl(string $url): string
    {
        $name = basename((string) parse_url($url, PHP_URL_PATH));

        return $name !== '' ? mb_substr(rawurldecode($name), 0, 255) : 'file';
    }
}
