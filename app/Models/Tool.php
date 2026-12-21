<?php

namespace App\Models;

use App\Models\Concerns\HasTags;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * ابزار / پیش‌نیاز (مدیریت ← معرفی ابزار). منبع صفحه‌ی عمومی /tools (show_public) و «ابزار مورد نیاز» پنل کاربر (show_portal).
 * گروه‌بندی با تگ است (HasTags، scope «tool»). فایل دانلود: فایل بارگذاری‌شده (file_path) یا لینک مستقیم (url).
 */
#[Fillable(['title', 'description', 'badge', 'tone', 'icon', 'version', 'size', 'btn_label', 'file_path', 'file_name', 'url', 'show_public', 'show_portal', 'sort_order'])]
class Tool extends Model
{
    use HasTags;

    public const DISK = 'uploads';

    public const DIRECTORY = 'tools';

    /** آیکن‌های قابل‌انتخاب در فرم (نام آیکن ⇒ عنوان). */
    public const ICONS = [
        'desktop_windows' => 'مانیتور (ریموت دسکتاپ)',
        'cast_connected' => 'اتصال شبکه (پشتیبانی آنلاین)',
        'memory' => 'پردازنده / پیش‌نیاز سیستمی',
        'database' => 'پایگاه داده (SQL Server)',
        'print' => 'پرینتر و سخت‌افزار',
        'verified_user' => 'امنیت و گواهی',
        'build' => 'ابزار عمومی',
    ];

    /** رنگ کارت ابزار تازه بر اساس آیکن آن. */
    public const ICON_TONES = ['desktop_windows' => 'orange', 'cast_connected' => 'blue', 'memory' => 'emerald', 'verified_user' => 'emerald'];

    /**
     * فقط این پسوندها بارگذاری می‌شوند. فایل داخل public/uploads می‌نشیند،
     * پس هرگز پسوند اجرایی سرور (php, phtml, phar, htaccess, …) به این فهرست اضافه نشود.
     */
    public const EXTENSIONS = ['exe', 'msi', 'bat', 'reg', 'pdf', 'zip', 'rar', '7z', 'txt', 'cer', 'docx', 'xlsx'];

    protected function casts(): array
    {
        return ['show_public' => 'boolean', 'show_portal' => 'boolean'];
    }

    protected static function booted(): void
    {
        // با حذف ابزار، فایل بارگذاری‌شده‌اش هم پاک می‌شود
        static::deleting(fn (Tool $tool) => $tool->deleteFile());
    }

    public function deleteFile(): void
    {
        if ($this->file_path) {
            Storage::disk(self::DISK)->delete($this->file_path);
        }
    }

    /** آدرس دانلود: فایل بارگذاری‌شده یا لینک مستقیم (null اگر هنوز هیچ‌کدام نیست). */
    protected function downloadUrl(): Attribute
    {
        return Attribute::get(fn () => $this->file_path ? asset('uploads/'.$this->file_path) : ($this->url ?: null));
    }

    /** upload | link | none */
    protected function source(): Attribute
    {
        return Attribute::get(fn () => $this->file_path ? 'upload' : ($this->url ? 'link' : 'none'));
    }

    /** همان شکلی که صفحه‌ی عمومی tools.blade.php می‌خواند. */
    public function toPublicArray(): array
    {
        return [
            'id' => 'tool-'.$this->id,
            'title' => $this->title,
            'category' => $this->tags->pluck('id')->implode(' '), // مقدار data-filter-category (شناسه‌ی تگ‌ها)
            'tags' => $this->tags->pluck('name')->all(),
            'badge' => $this->badge,
            'tone' => $this->tone,
            'icon' => $this->icon,
            'version' => $this->version,
            'size' => $this->size,
            'btn_label' => $this->btn_label,
            'description' => $this->description,
            'url' => $this->download_url,
            'file_name' => $this->file_path ? $this->file_name : null,
        ];
    }
}
