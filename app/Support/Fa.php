<?php

namespace App\Support;

class Fa
{
    /** تبدیل ارقام لاتین به فارسی (برای نمایش). */
    public static function digits(string|int|float $value): string
    {
        return strtr((string) $value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    /** تبدیل ارقام فارسی/عربی به لاتین (برای ذخیره و اعتبارسنجی). */
    public static function latin(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    /** برچسب حجم فایل با ارقام فارسی (مثلاً «۱۲ کیلوبایت»، «۳.۲ مگابایت»). */
    public static function fileSize(int $bytes): string
    {
        $kb = max(1, (int) round($bytes / 1024));

        return $kb >= 1024
            ? self::digits(number_format($kb / 1024, 1, '.', '')).' مگابایت'
            : self::digits($kb).' کیلوبایت';
    }
}
