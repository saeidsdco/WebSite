<?php

namespace App\Models;

use App\Support\Fa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** تیکت پشتیبانی یک کاربر؛ پیام‌ها در ticket_messages (پیام کارشناس: is_staff). */
#[Fillable(['user_id', 'product_id', 'subject', 'priority', 'status', 'last_message_at'])]
class Ticket extends Model
{
    /** وضعیت ⇒ عنوان */
    public const STATUSES = ['waiting' => 'منتظر پاسخ', 'review' => 'در حال بررسی', 'answered' => 'پاسخ‌داده‌شده', 'closed' => 'بسته‌شده'];

    /** اولویت ⇒ عنوان */
    public const PRIORITIES = ['normal' => 'عادی', 'urgent' => 'فوری'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(function (Ticket $ticket) {
            $ticket->messages()->whereNotNull('attachment_path')->each(fn (TicketMessage $m) => $m->deleteAttachment());
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('id');
    }

    /** آخرین پیام تیکت برای پیش‌نمایش فهرست، بدون بارگذاری کل تاریخچه گفتگو. */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(TicketMessage::class)->latestOfMany();
    }

    /** شماره‌ی نمایشی تیکت: شناسه‌ی افزایشی با ارقام فارسی. */
    protected function number(): Attribute
    {
        return Attribute::get(fn () => Fa::digits((string) $this->id));
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => self::STATUSES[$this->status] ?? $this->status);
    }
}
