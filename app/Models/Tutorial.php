<?php

namespace App\Models;

use App\Support\Fa;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * آموزش (مدیریت ← مدیریت آموزش‌ها). منبع صفحه‌ی عمومی /training (show_public) و «آموزش‌ها»ی پنل کاربر (show_portal).
 * نوع: ویدیو (لینک آپارات یا فایل ZIP بارگذاری‌شده) یا مقاله‌ی متنی. متن با ویرایشگر مشترک نوشته و با RichText پاک‌سازی می‌شود.
 */
#[Fillable(['product_id', 'title', 'kind', 'duration', 'url', 'file_path', 'file_name', 'content', 'show_public', 'show_portal'])]
class Tutorial extends Model
{
    public const DISK = 'uploads';

    public const DIRECTORY = 'tutorials';

    public const KINDS = ['video' => 'ویدیو', 'article' => 'مقاله متنی'];

    protected function casts(): array
    {
        return ['show_public' => 'boolean', 'show_portal' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (Tutorial $tutorial) => $tutorial->deleteFile());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function deleteFile(): void
    {
        if ($this->file_path) {
            Storage::disk(self::DISK)->delete($this->file_path);
        }
    }

    /** aparat | upload | none (فقط برای ویدیو معنی دارد) */
    protected function source(): Attribute
    {
        return Attribute::get(fn () => $this->file_path ? 'upload' : ($this->url ? 'aparat' : 'none'));
    }

    /** آدرس ویدیو: فایل بارگذاری‌شده یا لینک آپارات (null اگر هنوز هیچ‌کدام نیست). */
    protected function mediaUrl(): Attribute
    {
        return Attribute::get(fn () => $this->file_path ? asset('uploads/'.$this->file_path) : ($this->url ?: null));
    }

    /** همان شکلی که صفحه‌ی عمومی training.blade.php می‌خواند. */
    public function toPublicArray(): array
    {
        $html = RichText::sanitize((string) $this->content);

        return [
            'id' => 't'.$this->id,
            'title' => $this->title,
            'product' => $this->product?->name,
            'kind' => $this->kind === 'article' ? 'article' : 'video',
            'duration' => $this->duration ? Fa::digits($this->duration) : null,
            'url' => $this->kind === 'video' ? $this->media_url : null,
            'is_file' => (bool) $this->file_path,
            'content' => Str::limit(RichText::plain($html), 180),
            'content_html' => $html,
        ];
    }
}
