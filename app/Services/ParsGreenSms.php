<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * ارسال کد تایید با متد SendSms پارس‌گرین از شماره اختصاصی (SmsNumber).
 * موفقیت یعنی قرارگرفتن پیام در صف ارسال، نه تحویل قطعی.
 */
class ParsGreenSms
{
    public function sendOtp(string $mobile, string $code): void
    {
        $text = str_replace(':code', $code, (string) config('services.parsgreen.otp_text'));
        $this->send($mobile, $text);
    }

    public function send(string $mobile, string $text): void
    {
        $key = config('services.parsgreen.key');
        if (! $key) {
            throw new RuntimeException('ParsGreen API key is not configured.');
        }

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->withHeaders(['Authorization' => 'basic apikey:'.$key])
                ->post(config('services.parsgreen.url'), [
                    'SmsBody' => $text,
                    'Mobiles' => [$mobile],
                    'SmsNumber' => config('services.parsgreen.number'),
                ]);
        } catch (Throwable) {
            throw new RuntimeException('ParsGreen request failed.');
        }

        $ok = $response->successful()
            && $response->json('R_Success') === true
            && (int) $response->json('R_Code') === 0
            && (int) ($response->json('SuccessCount') ?? 1) > 0;

        if (! $ok) {
            throw new RuntimeException('ParsGreen rejected the SMS (HTTP '.$response->status().', code '.$response->json('R_Code').', msg '.$response->json('R_Message').').');
        }
    }
}
