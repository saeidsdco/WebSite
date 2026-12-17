<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * محصول/نرم‌افزار؛ «کلید محصول» (code) را مدیر دستی وارد می‌کند و باید یکتا باشد. ابزارها، آموزش‌ها، لایسنس‌ها و نسخه‌ها بعداً به محصول وصل می‌شوند.
 */
#[Fillable(['code', 'name', 'description', 'icon', 'is_public'])]
class Product extends Model
{
    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }
}
