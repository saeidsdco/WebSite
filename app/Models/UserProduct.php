<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * محصول تخصیص‌داده‌شده به یک کاربر (نسخه/لایسنس): مدیریت ← کاربران ← محصولات کاربر.
 * منبع «گزارشات و آمار» و ستون «محصولات» لیست کاربران. گروه‌ها همان ReleaseFile::GROUPS هستند.
 */
#[Fillable(['user_id', 'product_id', 'group_no', 'install_limit', 'is_demo', 'is_active', 'support_expires_at', 'config', 'deactivated_at'])]
class UserProduct extends Model
{
    protected function casts(): array
    {
        return [
            'group_no' => 'integer', 'install_limit' => 'integer', 'is_demo' => 'boolean', 'is_active' => 'boolean',
            'support_expires_at' => 'date', 'deactivated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** نشست‌های نصب این محصول روی سیستم‌های کاربر */
    public function sessions(): HasMany
    {
        return $this->hasMany(ProductSession::class);
    }

    protected function groupLabel(): Attribute
    {
        return Attribute::get(fn () => ReleaseFile::GROUPS[$this->group_no] ?? ReleaseFile::GROUPS[0]);
    }

    /** پشتیبانی تمام شده است (تاریخ پایان قبل از امروز). */
    public function supportExpired(): bool
    {
        return $this->support_expires_at !== null && $this->support_expires_at->lt(today());
    }
}
