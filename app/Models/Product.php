<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * محصول/نرم‌افزار. ابزارها، آموزش‌ها، لایسنس‌ها و نسخه‌ها بعداً به محصول وصل می‌شوند.
 */
#[Fillable(['name', 'description', 'is_public'])]
class Product extends Model
{
    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            $product->code ??= self::generateCode();
        });
    }

    /** کلید یکتای ۴ رقمی (در صورت پر شدن، ۶ رقمی). */
    public static function generateCode(): string
    {
        for ($i = 0; $i < 30; $i++) {
            $code = (string) random_int(1000, 9999);
            if (! self::where('code', $code)->exists()) {
                return $code;
            }
        }

        do {
            $code = (string) random_int(100000, 999999);
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
