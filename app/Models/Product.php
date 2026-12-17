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
        static::deleting(fn (Product $product) => $product->deleteIconFile());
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
}
