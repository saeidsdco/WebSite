<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** یک پیام در گفتگوی تیکت (is_staff = پاسخ کارشناس پشتیبانی). */
#[Fillable(['ticket_id', 'user_id', 'is_staff', 'body'])]
class TicketMessage extends Model
{
    protected function casts(): array
    {
        return ['is_staff' => 'boolean'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
