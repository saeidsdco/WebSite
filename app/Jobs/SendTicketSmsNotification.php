<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Models\User;
use App\Services\ParsGreenSms;
use App\Support\Fa;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendTicketSmsNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $ticketId,
        public string $event,
        public ?string $statusLabel = null,
    ) {}

    public function handle(ParsGreenSms $sms): void
    {
        $ticket = Ticket::with('user')->find($this->ticketId);
        if (! $ticket) {
            return;
        }

        $recipients = collect([$ticket->user])
            ->merge(User::query()
                ->whereIn('role', ['admin', 'support'])
                ->where('is_active', true)
                ->get())
            ->filter(fn ($user) => $user && $user->is_active && $user->mobile)
            ->unique('mobile')
            ->pluck('mobile')
            ->values()
            ->all();

        if ($recipients === []) {
            return;
        }

        $description = match ($this->event) {
            'created' => 'ثبت شد و در حال بررسی است',
            'customer_reply' => 'پاسخ جدید مشتری ثبت شد'.($this->statusLabel ? '؛ وضعیت: '.$this->statusLabel : ''),
            'staff_reply' => 'پاسخ جدید پشتیبانی ثبت شد'.($this->statusLabel ? '؛ وضعیت: '.$this->statusLabel : ''),
            'status' => 'وضعیت آن به «'.($this->statusLabel ?? 'جدید').'» تغییر کرد',
            'closed' => 'بسته شد',
            default => 'به‌روزرسانی شد',
        };

        // در پیامک، شماره فقط شناسه‌ی افزایشی تیکت است؛ سال شمسی به آن اضافه نمی‌شود.
        $ticketNumber = Fa::digits((string) $ticket->getKey());
        $message = 'تیکت شماره '.$ticketNumber.' '.$description.'.';

        try {
            foreach (array_chunk($recipients, 1000) as $chunk) {
                $sms->sendSms($message, $chunk);
            }
        } catch (Throwable $e) {
            Log::warning('Ticket SMS notification failed.', [
                'ticket_id' => $ticket->id,
                'event' => $this->event,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
