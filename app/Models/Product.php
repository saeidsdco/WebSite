<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * محصول/نرم‌افزار؛ «کلید محصول» (code) را مدیر دستی وارد می‌کند و باید یکتا باشد.
 * آیکن محصول یک فایل PNG است (icon_path در دیسک uploads) و در همه‌ی جاهایی که محصول نشان داده می‌شود
 * با کامپوننت <x-product-icon :product="$product" /> نمایش داده می‌شود.
 */
#[Fillable(['code', 'name', 'description', 'icon_path', 'is_public'])]
class Product extends Model
{
    public const ICON_DISK = 'uploads';

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    protected static function booted(): void
    {
        // با حذف محصول، فایل آیکن هم پاک می‌شود
        static::deleting(function (Product $product) {
            $product->deleteIconFile();
            // فایل‌های نصبی و آپدیت‌ها (همراه فایل‌هایشان روی دیسک) هم حذف می‌شوند
            $product->releaseFiles->each->delete();
        });
    }

    /** آدرس عمومی آیکن (null اگر هنوز آیکنی بارگذاری نشده). */
    protected function iconUrl(): Attribute
    {
        return Attribute::get(fn () => $this->icon_path ? asset('uploads/'.$this->icon_path) : null);
    }

    public function deleteIconFile(): void
    {
        if ($this->icon_path) {
            Storage::disk(self::ICON_DISK)->delete($this->icon_path);
        }
    }

    public function releaseFiles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReleaseFile::class);
    }

    /** آخرین نسخه‌ی منتشرشده بین فایل‌های نصبی و آپدیت‌ها (null اگر هنوز چیزی منتشر نشده). */
    public function latestReleaseVersion(): ?string
    {
        $versions = $this->releaseFiles->flatMap(fn (ReleaseFile $file) => [$file->version, ...$file->updates->pluck('version')])->all();
        usort($versions, [ReleaseFile::class, 'compareVersions']);

        return $versions[0] ?? null;
    }
}
