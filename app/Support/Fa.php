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

    /** سال شمسی یک تاریخ میلادی. */
    public static function jalaliYear(\DateTimeInterface $date): int
    {
        return self::toJalali($date)[0];
    }

    /** تاریخ شمسی با ارقام فارسی (مثلاً «۱۴۰۵/۰۹/۱۴»؛ با ساعت: «۱۴۰۵/۰۹/۱۴ · ۱۰:۲۵»). */
    public static function jalali(?\DateTimeInterface $date, bool $withTime = false): string
    {
        if (! $date) {
            return '—';
        }
        [$y, $m, $d] = self::toJalali($date);
        $text = sprintf('%04d/%02d/%02d', $y, $m, $d).($withTime ? ' · '.$date->format('H:i') : '');

        return self::digits($text);
    }

    /** @return array{0: int, 1: int, 2: int} سال، ماه، روز شمسی */
    private static function toJalali(\DateTimeInterface $date): array
    {
        $gy = (int) $date->format('Y');
        $gm = (int) $date->format('n');
        $gd = (int) $date->format('j');
        $daysBefore = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $daysBefore[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $jm = $days < 186 ? 1 + intdiv($days, 31) : 7 + intdiv($days - 186, 30);
        $jd = 1 + ($days < 186 ? $days % 31 : ($days - 186) % 30);

        return [$jy, $jm, $jd];
    }
}
