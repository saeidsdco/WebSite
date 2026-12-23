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

    /**
     * تاریخ شمسی واردشده («۱۴۰۵/۱۰/۱۱»، با ارقام فارسی یا لاتین و جداکننده‌ی / یا -) به تاریخ میلادی.
     * تاریخ نامعتبر (مثل ماه ۱۳ یا روز ۳۰ اسفندِ سال غیرکبیسه) null برمی‌گرداند.
     */
    public static function fromJalali(?string $value): ?\Carbon\CarbonImmutable
    {
        if (! preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', trim(self::latin((string) $value)), $m)) {
            return null;
        }
        [$jy, $jm, $jd] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($jy < 1300 || $jy > 1600 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) {
            return null;
        }

        $y = $jy + 1595;
        $days = -355668 + (365 * $y) + (intdiv($y, 33) * 8) + intdiv(($y % 33) + 3, 4) + $jd + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;
        if ($days > 36524) {
            $days--;
            $gy += 100 * intdiv($days, 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $leap = ($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0;
        $gm = 1;
        foreach ([31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31] as $length) {
            if ($gd <= $length) {
                break;
            }
            $gd -= $length;
            $gm++;
        }

        $date = \Carbon\CarbonImmutable::create($gy, $gm, $gd)->startOfDay();

        // رفت‌وبرگشت: روزی که در تقویم شمسی وجود ندارد رد می‌شود
        return self::toJalali($date) === [$jy, $jm, $jd] ? $date : null;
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
