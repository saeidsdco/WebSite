<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * ارسال کد تایید با متد SendOtp پارس‌گرین (POST /Apiv2/Message/SendOtp).
 *
 * متن پیامک را خود پارس‌گرین می‌سازد؛ AddName=true باعث می‌شود «نام تجاری» تعریف‌شده
 * در پنل (و تاییدشده توسط پشتیبانی) زیر کد نوشته شود.
 * موفقیت یعنی پذیرفته‌شدن درخواست توسط پارس‌گرین، نه تحویل قطعی پیامک.
 */
class ParsGreenSms
{
    public function sendOtp(string $mobile, string $code): void
    {
        $key = config('services.parsgreen.key');
        if (! $key) {
            throw new RuntimeException('ParsGreen API key is not configured.');
        }

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->asJson()
                ->withHeaders(['Authorization' => 'basic apikey:'.$key])
                ->post(config('services.parsgreen.otp_url'), [
                    'Mobile' => $mobile,
                    'SmsCode' => $code,
                    'AddName' => true,
                ]);
        } catch (Throwable) {
            throw new RuntimeException('ParsGreen request failed.');
        }

        // ساختار پاسخ SendOtp در مستندات نیامده؛ اگر فیلدهای R_Success / R_Code برگردند
        // (مثل بقیه متدها) همان‌ها را هم کنترل می‌کنیم، وگرنه به کد HTTP بسنده می‌شود.
        $body = $response->json();
        $ok = $response->successful()
            && (! is_array($body) || ! array_key_exists('R_Success', $body) || $body['R_Success'] === true)
            && (! is_array($body) || ! array_key_exists('R_Code', $body) || (int) $body['R_Code'] === 0);

        if (! $ok) {
            throw new RuntimeException('ParsGreen rejected the OTP (HTTP '.$response->status().', code '.$response->json('R_Code').', msg '.$response->json('R_Message').').');
        }
    }
}
