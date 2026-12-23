<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** یک پیام در گفتگوی تیکت (is_staff = پاسخ کارشناس پشتیبانی؛ پیوست روی دیسک خصوصی local). */
#[Fillable(['ticket_id', 'user_id', 'is_staff', 'body', 'attachment_path', 'attachment_name'])]
class TicketMessage extends Model
{
    public const DISK = 'local';

    public const DIRECTORY = 'ticket-attachments';

    /** سقف حجم پیوست به کیلوبایت (۱۰ مگابایت). */
    public const MAX_KB = 10240;

    protected function casts(): array
    {
        return ['is_staff' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (TicketMessage $message) => $message->deleteAttachment());
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * ذخیره‌ی پیوست روی دیسک خصوصی با نام تصادفی و پسوند خنثی (.bin)
     * تا پذیرش هر پسوندی هیچ خطر اجرایی روی سرور نداشته باشد.
     */
    public static function storeAttachment(UploadedFile $file): array
    {
        $path = $file->storeAs(self::DIRECTORY, Str::uuid().'.bin', self::DISK);
        $name = Str::limit(basename($file->getClientOriginalName() ?: 'attachment'), 180, '');

        return ['attachment_path' => $path, 'attachment_name' => $name];
    }

    public function deleteAttachment(): void
    {
        if ($this->attachment_path) {
            Storage::disk(self::DISK)->delete($this->attachment_path);
        }
    }
}
