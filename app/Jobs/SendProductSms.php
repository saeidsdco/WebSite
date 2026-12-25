<?php

namespace App\Jobs;

use App\Models\UserProduct;
use App\Services\ParsGreenSms;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendProductSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $productId,
        public string $message,
    ) {}

    public function handle(ParsGreenSms $sms): void
    {
        $mobiles = UserProduct::query()
            ->where('product_id', $this->productId)
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query->where('is_active', true)->whereNotNull('mobile'))
            ->with('user:id,mobile')
            ->get()
            ->pluck('user.mobile')
            ->filter()
            ->unique()
            ->values()
            ->all();

        try {
            foreach (array_chunk($mobiles, 1000) as $chunk) {
                $sms->sendSms($this->message, $chunk);
            }
        } catch (Throwable $e) {
            Log::error('Product SMS campaign failed.', [
                'product_id' => $this->productId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
