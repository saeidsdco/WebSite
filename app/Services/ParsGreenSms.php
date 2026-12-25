<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * ارسال کد تایید و پیامک متنی با API پارس‌گرین.
 * موفقیت یعنی پذیرفته‌شدن درخواست توسط سرویس، نه تحویل قطعی پیامک.
 */
class ParsGreenSms
{
    public function sendOtp(string $mobile, string $code): void
    {
        $key = $this->apiKey();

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
            throw new RuntimeException('ParsGreen OTP request failed.');
        }

        $this->assertAccepted($response, 'OTP');
    }

    /**
     * ارسال پیام متنی به یک یا چند شماره (حداکثر ۱۰۰۰ شماره در هر درخواست).
     *
     * @param array<int, string> $mobiles
     */
    public function sendSms(string $message, array $mobiles, ?string $sender = null): void
    {
        $key = $this->apiKey();
        $mobiles = array_values(array_unique(array_filter(array_map(
            static fn ($mobile) => preg_replace('/\D+/', '', (string) $mobile),
            $mobiles
        ))));

        if ($message === '' || $mobiles === []) {
            throw new RuntimeException('SMS message and at least one mobile number are required.');
        }

        if (count($mobiles) > 1000) {
            throw new RuntimeException('ParsGreen accepts at most 1000 mobile numbers per request.');
        }

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->asJson()
                ->withHeaders(['Authorization' => 'basic apikey:'.$key])
                ->post(config('services.parsgreen.sms_url'), [
                    'SmsBody' => $message,
                    'Mobiles' => $mobiles,
                    'SmsNumber' => $sender ?? config('services.parsgreen.number') ?? '',
                ]);
        } catch (Throwable) {
            throw new RuntimeException('ParsGreen SMS request failed.');
        }

        $this->assertAccepted($response, 'SMS');
    }

    private function apiKey(): string
    {
        $key = (string) config('services.parsgreen.key');
        if ($key === '') {
            throw new RuntimeException('ParsGreen API key is not configured.');
        }

        return $key;
    }

    private function assertAccepted($response, string $type): void
    {
        // پاسخ نمونه‌ی SendSms هنوز از مستندات در دسترس نیست؛ در صورت وجود
        // فیلدهای استاندارد R_Success / R_Code آن‌ها را نیز کنترل می‌کنیم.
        $body = $response->json();
        $ok = $response->successful()
            && (! is_array($body) || ! array_key_exists('R_Success', $body) || $body['R_Success'] === true)
            && (! is_array($body) || ! array_key_exists('R_Code', $body) || (int) $body['R_Code'] === 0);

        if (! $ok) {
            throw new RuntimeException(
                'ParsGreen '.$type.' rejected (HTTP '.$response->status().', code '.
                $response->json('R_Code').', msg '.$response->json('R_Message').').'
            );
        }
    }
}
