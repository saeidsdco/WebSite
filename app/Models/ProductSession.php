<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** نشست نصب یک محصولِ کاربر روی یک سیستم (مدیریت ← کاربران ← محصولات کاربر ← نشست‌ها). */
#[Fillable(['user_product_id', 'api_key', 'system_id', 'is_active', 'computer_name', 'username', 'version', 'login_count', 'last_login_at'])]
class ProductSession extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'login_count' => 'integer', 'last_login_at' => 'datetime'];
    }

    public function userProduct(): BelongsTo
    {
        return $this->belongsTo(UserProduct::class);
    }
}
