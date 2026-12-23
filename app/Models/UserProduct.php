<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * محصول تخصیص‌داده‌شده به یک کاربر (نسخه/لایسنس). منبع «گزارشات و آمار» و ستون «محصولات» لیست کاربران.
 * صفحه‌ی مدیریت «محصولات کاربر» هنوز ساخته نشده است.
 */
#[Fillable(['user_id', 'product_id', 'is_demo', 'is_active', 'support_expires_at', 'deactivated_at'])]
class UserProduct extends Model
{
    protected function casts(): array
    {
        return ['is_demo' => 'boolean', 'is_active' => 'boolean', 'support_expires_at' => 'date', 'deactivated_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
